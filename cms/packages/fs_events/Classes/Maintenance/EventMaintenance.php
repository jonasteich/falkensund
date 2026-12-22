<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Maintenance;

use Falkensund\FsEvents\Mail\RegistrationMail;
use Falkensund\FsEvents\Mail\RegistrationMailType;
use Falkensund\FsEvents\Registration\RegistrationRepository;
use Falkensund\FsEvents\Registration\RegistrationService;
use Symfony\Component\Messenger\MessageBusInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Time driven side of bookings. Works on the published state only, so it does not matter whether an
 * event was changed in live, by publishing a workspace or by an import.
 */
final readonly class EventMaintenance
{
    private const REMINDER_LEAD = 172800;

    public function __construct(
        private ConnectionPool $connectionPool,
        private RegistrationService $service,
        private MessageBusInterface $bus,
        private Context $context,
    ) {}

    /**
     * @return array{expired: int, promoted: int, cancellations: int, reminders: int, anonymised: int}
     */
    public function run(int $retentionDays): array
    {
        $result = ['expired' => 0, 'promoted' => 0];
        foreach ($this->eventsToSettle() as $eventUid) {
            $settled = $this->service->settle($eventUid);
            $result['expired'] += $settled['expired'];
            $result['promoted'] += $settled['promoted'];
        }
        return $result + [
            'cancellations' => $this->notifyOnce(
                'notified_cancellation',
                RegistrationMailType::EventCancelled,
                "e.state = 'cancelled' AND e.starts_at > :now AND r.status IN ('confirmed', 'waitlisted')",
                1
            ),
            'reminders' => $this->notifyOnce(
                'reminded_at',
                RegistrationMailType::Reminder,
                "e.state = 'scheduled' AND e.starts_at > :now AND e.starts_at <= :soon AND r.status = 'confirmed'",
                $this->now()
            ),
            'anonymised' => $this->anonymise($retentionDays),
        ];
    }

    /**
     * @return list<int>
     */
    private function eventsToSettle(): array
    {
        return array_map(intval(...), $this->connection()->executeQuery(
            "SELECT DISTINCT r.event FROM tx_fsevents_registration r
             INNER JOIN tx_fsevents_event e ON e.uid = r.event AND e.deleted = 0
             WHERE (r.status = 'pending' AND r.expires_at <= ?) OR (r.status = 'waitlisted' AND e.starts_at > ?)",
            [$this->now(), $this->now()],
            [Connection::PARAM_INT, Connection::PARAM_INT]
        )->fetchFirstColumn());
    }

    /**
     * The conditional UPDATE is the lock: with two commands running at the same time only one of them
     * changes the row and therefore only one mail is sent.
     */
    private function notifyOnce(string $marker, RegistrationMailType $mail, string $condition, int $value): int
    {
        $uids = $this->connection()->executeQuery(
            'SELECT r.uid FROM tx_fsevents_registration r INNER JOIN tx_fsevents_event e ON e.uid = r.event AND e.deleted = 0
             WHERE r.' . $marker . ' = 0 AND ' . $condition,
            ['now' => $this->now(), 'soon' => $this->now() + self::REMINDER_LEAD]
        )->fetchFirstColumn();
        $sent = 0;
        foreach ($uids as $uid) {
            if ((int)$this->connection()->update(RegistrationRepository::TABLE, [$marker => $value], ['uid' => (int)$uid, $marker => 0]) === 1) {
                $this->bus->dispatch(new RegistrationMail((int)$uid, $mail));
                $sent++;
            }
        }
        return $sent;
    }

    /**
     * Seats and status are kept for statistics, the person is removed.
     */
    private function anonymise(int $retentionDays): int
    {
        return (int)$this->connection()->executeStatement(
            "UPDATE tx_fsevents_registration r INNER JOIN tx_fsevents_event e ON e.uid = r.event
             SET r.first_name = '', r.last_name = '', r.email = '', r.note = ''
             WHERE r.email <> '' AND e.ends_at < ?",
            [$this->now() - $retentionDays * 86400],
            [Connection::PARAM_INT]
        );
    }

    private function connection(): Connection
    {
        return $this->connectionPool->getConnectionForTable(RegistrationRepository::TABLE);
    }

    private function now(): int
    {
        return (int)$this->context->getPropertyFromAspect('date', 'timestamp');
    }
}
