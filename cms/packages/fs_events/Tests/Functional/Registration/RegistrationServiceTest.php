<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Tests\Functional\Registration;

use Falkensund\FsCore\Tests\Functional\ExtensionTestCase;
use Falkensund\FsEvents\Mail\RegistrationMail;
use Falkensund\FsEvents\Registration\Registration;
use Falkensund\FsEvents\Registration\RegistrationException;
use Falkensund\FsEvents\Registration\RegistrationRepository;
use Falkensund\FsEvents\Registration\RegistrationRequest;
use Falkensund\FsEvents\Registration\RegistrationService;
use Falkensund\FsEvents\Registration\RegistrationStatus;
use Falkensund\FsEvents\Registration\RegistrationToken;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class RegistrationServiceTest extends ExtensionTestCase
{
    private RegistrationService $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->subject = $this->get(RegistrationService::class);
    }

    #[Test]
    public function pendingRegistrationReservesTheSeat(): void
    {
        $event = $this->event(['capacity' => 1, 'waitlist' => 1]);
        $first = $this->register($event, 'a@example.org');
        $second = $this->register($event, 'b@example.org');
        self::assertSame(0, $first->waitingSince);
        self::assertGreaterThan(0, $second->waitingSince);
        self::assertSame(RegistrationStatus::Waitlisted, $this->confirm($second)->status);
        self::assertSame(RegistrationStatus::Confirmed, $this->confirm($first)->status);
        self::assertSame(['confirm', 'confirm', 'waitlisted', 'confirmed'], $this->mails());
    }

    #[Test]
    public function sameAddressTwiceDoesNotTakeASecondSeat(): void
    {
        $event = $this->event(['capacity' => 5]);
        $registration = $this->register($event, 'a@example.org');
        $this->register($event, 'A@example.org');
        $this->confirm($registration);
        $this->register($event, 'a@example.org');
        self::assertCount(1, $this->get(RegistrationRepository::class)->findByEvent($event));
        self::assertSame(['confirm', 'confirm', 'confirmed', 'duplicate'], $this->mails());
    }

    #[Test]
    public function secondClickOnTheLinkChangesNothing(): void
    {
        $registration = $this->register($this->event(), 'a@example.org');
        $this->confirm($registration);
        self::assertSame(RegistrationStatus::Confirmed, $this->confirm($registration)->status);
        self::assertSame(['confirm', 'confirmed'], $this->mails());
    }

    #[Test]
    public function cancellationPromotesInOrderAndSkipsGroupsThatDoNotFit(): void
    {
        $event = $this->event(['capacity' => 2, 'waitlist' => 1, 'max_seats' => 4]);
        $first = $this->confirm($this->register($event, 'a@example.org', 2));
        $group = $this->confirm($this->register($event, 'group@example.org', 3));
        $single = $this->confirm($this->register($event, 'single@example.org'));
        $this->subject->cancelRegistration($first);
        self::assertSame(RegistrationStatus::Waitlisted, $this->find($group)->status);
        self::assertSame(RegistrationStatus::Confirmed, $this->find($single)->status);
        self::assertSame(['cancelled', 'promoted'], array_slice($this->mails(), -2));
    }

    #[Test]
    public function settleReleasesExpiredSeats(): void
    {
        $event = $this->event(['capacity' => 1, 'waitlist' => 1]);
        $lazy = $this->register($event, 'lazy@example.org');
        $waiting = $this->confirm($this->register($event, 'waiting@example.org'));
        $this->getConnectionPool()->getConnectionForTable(RegistrationRepository::TABLE)
            ->update(RegistrationRepository::TABLE, ['expires_at' => 1], ['uid' => $lazy->uid]);
        self::assertSame(['expired' => 1, 'promoted' => 1], $this->subject->settle($event));
        self::assertSame(['expired' => 0, 'promoted' => 0], $this->subject->settle($event));
        self::assertSame(RegistrationStatus::Confirmed, $this->find($waiting)->status);
        $this->expectExceptionMessage(RegistrationException::LINK_EXPIRED);
        $this->confirm($lazy);
    }

    /**
     * @param array<string, int|string> $event
     */
    #[Test]
    #[DataProvider('closedEvents')]
    public function closedEventRefuses(array $event, string $reason, int $seats = 1): void
    {
        $uid = $this->event($event);
        $this->expectExceptionMessage($reason);
        $this->register($uid, 'a@example.org', $seats);
    }

    /**
     * @return iterable<string, array{0: array<string, int|string>, 1: string, 2?: int}>
     */
    public static function closedEvents(): iterable
    {
        yield 'started' => [['starts_at' => 1], RegistrationException::CLOSED];
        yield 'deadline over' => [['registration_deadline' => 1], RegistrationException::CLOSED];
        yield 'cancelled' => [['state' => 'cancelled'], RegistrationException::CLOSED];
        yield 'hidden' => [['hidden' => 1], RegistrationException::CLOSED];
        yield 'publication ended' => [['endtime' => 1], RegistrationException::CLOSED];
        yield 'no registration' => [['registration_enabled' => 0], RegistrationException::CLOSED];
        yield 'deleted' => [['deleted' => 1], RegistrationException::UNKNOWN];
        yield 'draft in a workspace' => [['t3ver_wsid' => 1], RegistrationException::UNKNOWN];
        yield 'too many seats' => [['max_seats' => 2], RegistrationException::TOO_MANY_SEATS, 3];
        yield 'full without waiting list' => [['capacity' => 1, 'max_seats' => 2, 'waitlist' => 0], RegistrationException::FULL, 2];
    }

    #[Test]
    public function foreignTokenIsUnknown(): void
    {
        $registration = $this->register($this->event(), 'a@example.org');
        $this->expectExceptionMessage(RegistrationException::UNKNOWN);
        $this->subject->confirm($registration->uid . '-' . str_repeat('0', 64));
    }

    /**
     * @param array<string, int|string> $fields
     */
    private function event(array $fields = []): int
    {
        $connection = $this->getConnectionPool()->getConnectionForTable('tx_fsevents_event');
        $connection->insert('tx_fsevents_event', $fields + [
            'pid' => 1, 'title' => 'Test', 'state' => 'scheduled', 'registration_enabled' => 1, 'max_seats' => 1,
            'starts_at' => time() + 604800, 'ends_at' => time() + 608400,
        ]);
        return (int)$connection->lastInsertId();
    }

    private function register(int $event, string $email, int $seats = 1): Registration
    {
        $request = new RegistrationRequest();
        $request->firstName = 'Fenna';
        $request->lastName = 'Harms';
        $request->email = $email;
        $request->seats = $seats;
        $this->subject->register($event, $request, 'falkensund', 0);
        $all = $this->get(RegistrationRepository::class)->findByEvent($event);
        return array_find($all, static fn(Registration $item): bool => strtolower($item->email) === strtolower($email))
            ?? throw new \RuntimeException('Not stored', 1766392001);
    }

    private function confirm(Registration $registration): Registration
    {
        return $this->subject->confirm($this->get(RegistrationToken::class)->create($registration));
    }

    private function find(Registration $registration): Registration
    {
        return $this->get(RegistrationRepository::class)->find($registration->uid) ?? throw new \RuntimeException('Gone', 1766392002);
    }

    /**
     * @return list<string>
     */
    private function mails(): array
    {
        return array_map(static fn(string $body): string => preg_match('/RegistrationMailType:(\w+)/', $body, $match) === 1 ? strtolower($match[1]) : '?', $this->queuedMessages(RegistrationMail::class));
    }
}
