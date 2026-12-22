<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Registration;

use Doctrine\DBAL\ArrayParameterType;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Plain DBAL on purpose: booking needs row locks and transactions, which Extbase persistence does not offer.
 */
final readonly class RegistrationRepository
{
    public const TABLE = 'tx_fsevents_registration';

    public function __construct(private ConnectionPool $connectionPool) {}

    /**
     * Serializes all bookings of one event. QueryBuilder::forUpdate() is not usable: TYPO3's wrapper
     * drops the clause without notice (verified with 14.3.14), therefore the statement is written out.
     *
     * @template T
     * @param \Closure(array<string, mixed>): T $callback receives the live event row
     * @return T
     */
    public function withLockedEvent(int $eventUid, \Closure $callback): mixed
    {
        $connection = $this->connection();
        return $connection->transactional(static function () use ($connection, $eventUid, $callback): mixed {
            $event = $connection->fetchAssociative(
                'SELECT * FROM tx_fsevents_event WHERE uid = ? AND deleted = 0 AND sys_language_uid IN (0, -1) AND t3ver_wsid = 0 FOR UPDATE',
                [$eventUid]
            );
            if ($event === false) {
                throw new RegistrationException(RegistrationException::UNKNOWN);
            }
            return $callback($event);
        });
    }

    public function find(int $uid): ?Registration
    {
        $row = $uid > 0 ? $this->connection()->select(['*'], self::TABLE, ['uid' => $uid])->fetchAssociative() : false;
        return $row === false ? null : Registration::fromRow($row);
    }

    public function findActiveByEmail(int $eventUid, string $email, int $now): ?Registration
    {
        foreach ($this->findByEvent($eventUid) as $registration) {
            if ($registration->status->isActive() && !$registration->isOverdue($now) && mb_strtolower($registration->email) === mb_strtolower($email)) {
                return $registration;
            }
        }
        return null;
    }

    /**
     * @return list<Registration> in booking order
     */
    public function findByEvent(int $eventUid, ?RegistrationStatus $status = null): array
    {
        $criteria = ['event' => $eventUid] + ($status !== null ? ['status' => $status->value] : []);
        $rows = $this->connection()->select(['*'], self::TABLE, $criteria, [], ['waiting_since' => 'ASC', 'uid' => 'ASC'])->fetchAllAssociative();
        return array_map(Registration::fromRow(...), $rows);
    }

    public function occupancy(int $eventUid, int $capacity, int $now): Occupancy
    {
        return $this->occupancies([$eventUid => $capacity], $now)[$eventUid];
    }

    /**
     * @param array<int, int> $capacities event uid => capacity
     * @return array<int, Occupancy>
     */
    public function occupancies(array $capacities, int $now): array
    {
        if ($capacities === []) {
            return [];
        }
        $rows = $this->connection()->executeQuery(
            'SELECT event,
                    SUM(CASE WHEN status = \'confirmed\' OR (status = \'pending\' AND waiting_since = 0 AND expires_at > ?) THEN seats ELSE 0 END) AS occupied,
                    SUM(CASE WHEN status = \'waitlisted\' OR (status = \'pending\' AND waiting_since > 0 AND expires_at > ?) THEN 1 ELSE 0 END) AS waiting
             FROM ' . self::TABLE . ' WHERE event IN (?) GROUP BY event',
            [$now, $now, array_keys($capacities)],
            [Connection::PARAM_INT, Connection::PARAM_INT, ArrayParameterType::INTEGER]
        )->fetchAllAssociativeIndexed();
        $result = [];
        foreach ($capacities as $eventUid => $capacity) {
            $result[$eventUid] = new Occupancy($capacity, (int)($rows[$eventUid]['occupied'] ?? 0), (int)($rows[$eventUid]['waiting'] ?? 0));
        }
        return $result;
    }

    /**
     * Earliest moment at which a pending registration releases its seats again.
     *
     * @param list<int> $eventUids
     */
    public function nextExpiry(array $eventUids, int $now): ?\DateTimeImmutable
    {
        if ($eventUids === []) {
            return null;
        }
        $timestamp = (int)$this->connection()->executeQuery(
            'SELECT MIN(expires_at) FROM ' . self::TABLE . ' WHERE status = \'pending\' AND expires_at > ? AND event IN (?)',
            [$now, $eventUids],
            [Connection::PARAM_INT, ArrayParameterType::INTEGER]
        )->fetchOne();
        return $timestamp > 0 ? new \DateTimeImmutable('@' . $timestamp) : null;
    }

    /**
     * @param array<string, int|string> $values
     */
    public function insert(array $values, int $now): Registration
    {
        $connection = $this->connection();
        $connection->insert(self::TABLE, $values + ['crdate' => $now, 'tstamp' => $now]);
        return $this->find((int)$connection->lastInsertId()) ?? throw new \LogicException('Registration vanished inside its own transaction.', 1766392002);
    }

    /**
     * @param array<string, int|string> $values
     */
    public function update(Registration $registration, array $values, int $now): Registration
    {
        $this->connection()->update(self::TABLE, $values + ['tstamp' => $now], ['uid' => $registration->uid]);
        return $this->find($registration->uid) ?? throw new \LogicException('Registration vanished inside its own transaction.', 1766392003);
    }

    private function connection(): Connection
    {
        return $this->connectionPool->getConnectionForTable(self::TABLE);
    }
}
