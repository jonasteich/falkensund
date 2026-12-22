<?php

declare(strict_types=1);

namespace Falkensund\FsService\Outage;

use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;

final readonly class OutageRepository
{
    public const TABLE = 'tx_fsservice_outage';
    public const COMMODITIES = ['power', 'gas', 'water', 'heat', 'fiber', 'light'];

    public function __construct(
        private ConnectionPool $connectionPool,
        private PageRepository $pageRepository,
        private Context $context,
    ) {}

    /**
     * Started and not resolved. The expected end is a promise, not a fact: an overdue outage stays visible.
     *
     * @return list<array<string, mixed>>
     */
    public function findCurrent(string $commodity = ''): array
    {
        return $this->find("state <> 'resolved' AND starts_at <= :now", $commodity);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findPlanned(string $commodity = ''): array
    {
        return $this->find("state <> 'resolved' AND starts_at > :now", $commodity, 'ASC');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findResolvedSince(int $timestamp, string $commodity = ''): array
    {
        return $this->find("state = 'resolved' AND resolved_at >= :since", $commodity, 'DESC', $timestamp);
    }

    /**
     * People must hear about an outage even if nobody has translated it yet. The original text is delivered then.
     *
     * @param array<string, mixed> $outage
     * @return array<string, mixed>
     */
    public function present(array $outage): array
    {
        $overlay = $this->pageRepository->getLanguageOverlay(self::TABLE, $outage);
        $row = $overlay ?? $outage;
        $time = static fn(string $field): ?string => (int)$outage[$field] > 0 ? date(DATE_ATOM, (int)$outage[$field]) : null;
        return [
            'id' => (int)$outage['uid'],
            'title' => $row['title'],
            'translated' => isset($row['_LOCALIZED_UID']) || $this->context->getPropertyFromAspect('language', 'id') === 0,
            'commodity' => $outage['commodity'],
            'kind' => $outage['kind'],
            'state' => $outage['state'],
            'description' => (string)$row['description'],
            'districts' => array_values(array_filter(array_map(trim(...), explode("\n", (string)$outage['districts'])))),
            'streets' => $outage['streets'],
            'startsAt' => $time('starts_at'),
            'expectedEnd' => $time('expected_end'),
            'resolvedAt' => $time('resolved_at'),
            'updates' => $this->updates((int)$outage['uid']),
        ];
    }

    /**
     * Inline relations are written through the parent, which needs the complete list of children.
     *
     * @return list<int>
     */
    public function findUpdateIds(int $outage): array
    {
        return array_map(intval(...), $this->connectionPool->getConnectionForTable('tx_fsservice_outage_update')
            ->select(['uid'], 'tx_fsservice_outage_update', ['outage' => $outage, 'deleted' => 0, 'sys_language_uid' => 0])->fetchFirstColumn());
    }

    /**
     * @return list<array{at: string, message: string}>
     */
    private function updates(int $outage): array
    {
        $rows = $this->connectionPool->getConnectionForTable('tx_fsservice_outage_update')->select(
            ['*'],
            'tx_fsservice_outage_update',
            ['outage' => $outage, 'deleted' => 0, 'sys_language_uid' => 0],
            [],
            ['happened_at' => 'DESC']
        )->fetchAllAssociative();
        return array_map(fn(array $row): array => [
            'at' => date(DATE_ATOM, (int)$row['happened_at']),
            'message' => (string)($this->pageRepository->getLanguageOverlay('tx_fsservice_outage_update', $row) ?? $row)['message'],
        ], $rows);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function find(string $condition, string $commodity, string $direction = 'DESC', int $since = 0): array
    {
        $parameters = ['now' => (int)$this->context->getPropertyFromAspect('date', 'timestamp'), 'since' => $since, 'commodity' => $commodity];
        return $this->connectionPool->getConnectionForTable(self::TABLE)->executeQuery(
            'SELECT * FROM ' . self::TABLE . ' WHERE deleted = 0 AND hidden = 0 AND sys_language_uid IN (0, -1) AND ' . $condition
            . ($commodity === '' ? '' : ' AND commodity = :commodity')
            . ' ORDER BY starts_at ' . $direction . ', uid DESC LIMIT 100',
            array_filter($parameters, static fn(string $name): bool => str_contains($condition, ':' . $name) || ($name === 'commodity' && $commodity !== ''), ARRAY_FILTER_USE_KEY),
            ['now' => Connection::PARAM_INT, 'since' => Connection::PARAM_INT]
        )->fetchAllAssociative();
    }
}
