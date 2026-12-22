<?php

declare(strict_types=1);

namespace Falkensund\FsService\Meter;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

final readonly class ReadingService
{
    public const TABLE = 'tx_fsservice_reading';
    private const MAX_AGE_DAYS = 90;
    /** Daily consumption above this multiple of the previous average is accepted, but checked by a person. */
    private const SUSPICIOUS_FACTOR = 5;

    public function __construct(
        private ConnectionPool $connectionPool,
        private Context $context,
    ) {}

    /**
     * @return array{needsReview: bool}
     * @throws ReadingRejected
     */
    public function submit(int $meter, int $pid, int $value, string $readOn): array
    {
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $readOn);
        if ($day === false || $day->format('Y-m-d') !== $readOn) {
            throw new ReadingRejected(ReadingRejected::INVALID_DATE, 'readOn');
        }
        $today = new \DateTimeImmutable(date('Y-m-d', $this->now()));
        if ($day > $today) {
            throw new ReadingRejected(ReadingRejected::FUTURE, 'readOn');
        }
        if ($day < $today->modify('-' . self::MAX_AGE_DAYS . ' days')) {
            throw new ReadingRejected(ReadingRejected::TOO_OLD, 'readOn');
        }

        $connection = $this->connection();
        try {
            return $connection->transactional(function () use ($connection, $meter, $pid, $value, $readOn): array {
                // Two readings of the same meter must see each other, otherwise both could pass the comparison.
                $connection->executeQuery('SELECT uid FROM tx_fsservice_meter WHERE uid = ? FOR UPDATE', [$meter])->fetchOne();
                $history = $this->history($meter);
                $previous = array_find($history, static fn(array $row): bool => $row['readOn'] < $readOn);
                $next = array_find(array_reverse($history), static fn(array $row): bool => $row['readOn'] > $readOn);
                if ($previous !== null && $value < $previous['value']) {
                    throw new ReadingRejected(ReadingRejected::TOO_LOW, 'amount');
                }
                if ($next !== null && $value > $next['value']) {
                    throw new ReadingRejected(ReadingRejected::TOO_HIGH, 'amount');
                }
                $needsReview = $this->isSuspicious($history, $value, $readOn);
                $connection->insert(self::TABLE, [
                    'pid' => $pid,
                    'meter' => $meter,
                    'value' => $value,
                    'read_on' => $readOn,
                    'source' => 'customer',
                    'needs_review' => (int)$needsReview,
                    'crdate' => $this->now(),
                    'tstamp' => $this->now(),
                ]);
                return ['needsReview' => $needsReview];
            });
        } catch (UniqueConstraintViolationException) {
            throw new ReadingRejected(ReadingRejected::DUPLICATE, 'readOn');
        }
    }

    /**
     * @return list<array{readOn: string, value: int, source: string, needsReview: bool}> newest first
     */
    public function history(int $meter): array
    {
        return array_map(static fn(array $row): array => [
            'readOn' => (string)$row['read_on'],
            'value' => (int)$row['value'],
            'source' => (string)$row['source'],
            'needsReview' => (bool)$row['needs_review'],
        ], $this->connection()->select(['*'], self::TABLE, ['meter' => $meter], [], ['read_on' => 'DESC'], 60)->fetchAllAssociative());
    }

    /**
     * @param list<array{readOn: string, value: int, source: string, needsReview: bool}> $history newest first
     */
    private function isSuspicious(array $history, int $value, string $readOn): bool
    {
        $before = array_values(array_filter($history, static fn(array $row): bool => $row['readOn'] < $readOn));
        if (count($before) < 2) {
            return false;
        }
        $oldest = $before[array_key_last($before)];
        $average = ($before[0]['value'] - $oldest['value']) / max(1, $this->days($oldest['readOn'], $before[0]['readOn']));
        $current = ($value - $before[0]['value']) / max(1, $this->days($before[0]['readOn'], $readOn));
        return $average > 0 && $current > $average * self::SUSPICIOUS_FACTOR;
    }

    private function days(string $from, string $to): int
    {
        return (int)(new \DateTimeImmutable($from))->diff(new \DateTimeImmutable($to))->days;
    }

    private function connection(): Connection
    {
        return $this->connectionPool->getConnectionForTable(self::TABLE);
    }

    private function now(): int
    {
        return (int)$this->context->getPropertyFromAspect('date', 'timestamp');
    }
}
