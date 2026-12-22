<?php

declare(strict_types=1);

namespace Falkensund\FsService\Tariff;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\FrontendRestrictionContainer;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final readonly class TariffRepository
{
    public const TABLE = 'tx_fsservice_tariff';

    public function __construct(
        private ConnectionPool $connectionPool,
        private PageRepository $pageRepository,
    ) {}

    /**
     * Dates and limits are checked after the workspace overlay, so that a price change is previewable.
     *
     * @return list<array<string, mixed>> translated rows
     */
    public function findValid(string $commodity, \DateTimeInterface $day, int $consumption, int $storagePid): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->setRestrictions(GeneralUtility::makeInstance(FrontendRestrictionContainer::class));
        $rows = $queryBuilder->select('*')->from(self::TABLE)->where(
            $queryBuilder->expr()->eq('commodity', $queryBuilder->createNamedParameter($commodity)),
            $queryBuilder->expr()->in('sys_language_uid', [0, -1]),
            $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($storagePid, Connection::PARAM_INT)),
        )->orderBy('sorting')->executeQuery()->fetchAllAssociative();

        $today = $day->format('Y-m-d');
        $valid = [];
        foreach ($rows as $row) {
            $this->pageRepository->versionOL(self::TABLE, $row);
            $row = is_array($row) ? $this->pageRepository->getLanguageOverlay(self::TABLE, $row) : null;
            if ($row === null
                || ($row['valid_from'] ?? '') > $today
                || (!empty($row['valid_until']) && $row['valid_until'] < $today)
                || (int)$row['min_consumption'] > $consumption
                || ((int)$row['max_consumption'] > 0 && (int)$row['max_consumption'] < $consumption)
            ) {
                continue;
            }
            $valid[] = $row;
        }
        return $valid;
    }
}
