<?php

declare(strict_types=1);

namespace Falkensund\FsMagazine\Domain;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\FrontendRestrictionContainer;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final readonly class TopicRepository
{
    public function __construct(
        private ConnectionPool $connectionPool,
        private PageRepository $pageRepository,
    ) {}

    /**
     * Topics that are used by at least one of the given articles.
     *
     * @param list<int> $articleIds uids of default language pages
     * @return list<array{id: int, title: string, slug: string, count: int}>
     */
    public function findUsedBy(array $articleIds): array
    {
        if ($articleIds === []) {
            return [];
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_category');
        $queryBuilder->setRestrictions(GeneralUtility::makeInstance(FrontendRestrictionContainer::class));
        $rows = $queryBuilder->select('sys_category.*')
            ->from('sys_category')
            ->join('sys_category', 'sys_category_record_mm', 'mm', (string)$queryBuilder->expr()->and(
                $queryBuilder->expr()->eq('mm.uid_local', $queryBuilder->quoteIdentifier('sys_category.uid')),
                $queryBuilder->expr()->eq('mm.tablenames', $queryBuilder->createNamedParameter('pages')),
                $queryBuilder->expr()->eq('mm.fieldname', $queryBuilder->createNamedParameter('categories')),
                $queryBuilder->expr()->in('mm.uid_foreign', $queryBuilder->createNamedParameter($articleIds, Connection::PARAM_INT_ARRAY)),
            ))
            ->orderBy('sys_category.sorting')
            ->executeQuery()->fetchAllAssociative();

        $topics = [];
        foreach ($rows as $row) {
            $uid = (int)$row['uid'];
            if (isset($topics[$uid])) {
                $topics[$uid]['count']++;
                continue;
            }
            $overlay = $this->pageRepository->getLanguageOverlay('sys_category', $row) ?? $row;
            $topics[$uid] = ['id' => $uid, 'title' => (string)$overlay['title'], 'slug' => (string)$overlay['fs_slug'], 'count' => 1];
        }
        return array_values($topics);
    }
}
