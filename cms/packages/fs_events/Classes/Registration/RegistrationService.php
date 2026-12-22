<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Registration;

use Falkensund\FsEvents\Mail\RegistrationMail;
use Falkensund\FsEvents\Mail\RegistrationMailType;
use Symfony\Component\Messenger\MessageBusInterface;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Context\Context;

/**
 * All state transitions of a registration. Every transition runs while the event row is locked,
 * mails and cache flushes happen after the commit.
 */
final readonly class RegistrationService
{
    private const CONFIRMATION_TTL = 86400;

    public function __construct(
        private RegistrationRepository $registrations,
        private RegistrationToken $token,
        private MessageBusInterface $bus,
        private CacheManager $cacheManager,
        private Context $context,
    ) {}

    /**
     * Never tells whether an address is already registered: the answer goes to the mailbox only.
     *
     * @throws RegistrationException
     */
    public function register(int $eventUid, RegistrationRequest $request, string $site, int $language): void
    {
        $now = $this->now();
        $email = trim($request->email);
        [$registration, $mail] = $this->registrations->withLockedEvent($eventUid, function (array $event) use ($request, $site, $language, $now, $email): array {
            $this->assertOpen($event, $now);
            if ($request->seats > max(1, (int)$event['max_seats'])) {
                throw new RegistrationException(RegistrationException::TOO_MANY_SEATS);
            }
            $existing = $this->registrations->findActiveByEmail((int)$event['uid'], $email, $now);
            if ($existing !== null) {
                return [$existing, $existing->status === RegistrationStatus::Pending ? RegistrationMailType::Confirm : RegistrationMailType::Duplicate];
            }
            $occupancy = $this->registrations->occupancy((int)$event['uid'], (int)$event['capacity'], $now);
            $direct = $occupancy->acceptsDirectly($request->seats);
            if (!$direct && !(bool)$event['waitlist']) {
                throw new RegistrationException(RegistrationException::FULL);
            }
            return [$this->registrations->insert([
                'pid' => (int)$event['pid'],
                'event' => (int)$event['uid'],
                'status' => RegistrationStatus::Pending->value,
                'seats' => $request->seats,
                'first_name' => trim($request->firstName),
                'last_name' => trim($request->lastName),
                'email' => $email,
                'note' => trim($request->note),
                'site' => $site,
                'language' => $language,
                'expires_at' => min($now + self::CONFIRMATION_TTL, $this->deadline($event)),
                'waiting_since' => $direct ? 0 : $now,
            ], $now), RegistrationMailType::Confirm];
        });
        $this->publish($registration, $mail);
    }

    /**
     * Idempotent: a second click on the link reports the current state.
     *
     * @throws RegistrationException
     */
    public function confirm(string $token): Registration
    {
        $now = $this->now();
        $promoted = [];
        $changed = false;
        $registration = $this->registrations->withLockedEvent($this->resolve($token)->event, function (array $event) use ($token, $now, &$promoted, &$changed): Registration {
            $registration = $this->resolve($token);
            if (in_array($registration->status, [RegistrationStatus::Confirmed, RegistrationStatus::Waitlisted], true)) {
                return $registration;
            }
            if ($registration->status !== RegistrationStatus::Pending || $registration->isOverdue($now) || $event['state'] !== 'scheduled') {
                throw new RegistrationException(RegistrationException::LINK_EXPIRED);
            }
            $changed = true;
            if ($registration->waitingSince === 0) {
                return $this->registrations->update($registration, ['status' => RegistrationStatus::Confirmed->value], $now);
            }
            $registration = $this->registrations->update($registration, ['status' => RegistrationStatus::Waitlisted->value], $now);
            $promoted = $this->promote($event, $now);
            return $this->registrations->find($registration->uid) ?? $registration;
        });
        if ($changed) {
            $mail = $registration->status === RegistrationStatus::Confirmed ? RegistrationMailType::Confirmed : RegistrationMailType::Waitlisted;
            $this->publish($registration, $mail);
            $this->announcePromotions(array_filter($promoted, static fn(Registration $other): bool => $other->uid !== $registration->uid));
        }
        return $registration;
    }

    /**
     * @throws RegistrationException
     */
    public function cancel(string $token): Registration
    {
        return $this->cancelRegistration($this->resolve($token));
    }

    public function cancelRegistration(Registration $registration): Registration
    {
        $now = $this->now();
        $promoted = [];
        $changed = false;
        $registration = $this->registrations->withLockedEvent($registration->event, function (array $event) use ($registration, $now, &$promoted, &$changed): Registration {
            $current = $this->registrations->find($registration->uid) ?? throw new RegistrationException(RegistrationException::UNKNOWN);
            if (!$current->status->isActive()) {
                return $current;
            }
            $changed = true;
            $current = $this->registrations->update($current, ['status' => RegistrationStatus::Cancelled->value], $now);
            $promoted = $this->promote($event, $now);
            return $current;
        });
        if ($changed) {
            $this->publish($registration, RegistrationMailType::Cancelled);
            $this->announcePromotions($promoted);
        }
        return $registration;
    }

    /**
     * Called by the maintenance command: releases expired seats and fills seats added by a higher capacity.
     *
     * @return array{expired: int, promoted: int}
     */
    public function settle(int $eventUid): array
    {
        $now = $this->now();
        $expired = 0;
        $promoted = $this->registrations->withLockedEvent($eventUid, function (array $event) use ($now, &$expired): array {
            foreach ($this->registrations->findByEvent((int)$event['uid'], RegistrationStatus::Pending) as $registration) {
                if ($registration->isOverdue($now)) {
                    $this->registrations->update($registration, ['status' => RegistrationStatus::Expired->value], $now);
                    $expired++;
                }
            }
            return $this->promote($event, $now);
        });
        if ($expired > 0 || $promoted !== []) {
            $this->flushEvent($eventUid);
        }
        $this->announcePromotions($promoted);
        return ['expired' => $expired, 'promoted' => count($promoted)];
    }

    /**
     * @throws RegistrationException
     */
    public function resolve(string $token): Registration
    {
        $registration = $this->registrations->find($this->token->extractUid($token));
        if ($registration === null || !$this->token->isValid($token, $registration)) {
            throw new RegistrationException(RegistrationException::UNKNOWN);
        }
        return $registration;
    }

    /**
     * @param array<string, mixed> $event
     */
    public function isOpen(array $event, int $now): bool
    {
        return (bool)$event['registration_enabled'] && $event['state'] === 'scheduled' && !(bool)$event['hidden']
            && (int)$event['starttime'] <= $now && ((int)$event['endtime'] === 0 || (int)$event['endtime'] > $now)
            && $this->deadline($event) > $now;
    }

    /**
     * First come, first served. A group that is too large for the free seats does not block smaller ones.
     *
     * @param array<string, mixed> $event
     * @return list<Registration>
     */
    private function promote(array $event, int $now): array
    {
        if (!$this->isScheduledInFuture($event, $now)) {
            return [];
        }
        $promoted = [];
        $occupancy = $this->registrations->occupancy((int)$event['uid'], (int)$event['capacity'], $now);
        $free = $occupancy->free() ?? PHP_INT_MAX;
        foreach ($this->registrations->findByEvent((int)$event['uid'], RegistrationStatus::Waitlisted) as $waiting) {
            if ($waiting->seats <= $free) {
                $free -= $waiting->seats;
                $promoted[] = $this->registrations->update($waiting, ['status' => RegistrationStatus::Confirmed->value], $now);
            }
        }
        return $promoted;
    }

    /**
     * @param array<string, mixed> $event
     */
    private function assertOpen(array $event, int $now): void
    {
        if (!$this->isOpen($event, $now)) {
            throw new RegistrationException(RegistrationException::CLOSED);
        }
    }

    /**
     * @param array<string, mixed> $event
     */
    private function isScheduledInFuture(array $event, int $now): bool
    {
        return $event['state'] === 'scheduled' && (int)$event['starts_at'] > $now;
    }

    /**
     * @param array<string, mixed> $event
     */
    private function deadline(array $event): int
    {
        $startsAt = (int)$event['starts_at'];
        $deadline = (int)$event['registration_deadline'];
        return $deadline > 0 ? min($deadline, $startsAt) : $startsAt;
    }

    /**
     * @param iterable<Registration> $promoted
     */
    private function announcePromotions(iterable $promoted): void
    {
        foreach ($promoted as $registration) {
            $this->publish($registration, RegistrationMailType::Promoted);
        }
    }

    private function publish(Registration $registration, RegistrationMailType $mail): void
    {
        $this->bus->dispatch(new RegistrationMail($registration->uid, $mail));
        $this->flushEvent($registration->event);
    }

    private function flushEvent(int $eventUid): void
    {
        $this->cacheManager->flushCachesByTag('tx_fsevents_event_' . $eventUid);
    }

    private function now(): int
    {
        return (int)$this->context->getPropertyFromAspect('date', 'timestamp');
    }
}
