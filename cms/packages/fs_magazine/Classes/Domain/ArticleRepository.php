<?php

declare(strict_types=1);

namespace Falkensund\FsMagazine\Domain;

use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\FrontendRestrictionContainer;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Articles are pages. Queries start from the default language and are overlaid afterwards,
 * because QueryBuilderPaginator explicitly does not support overlays (Feature #102194).
 */
final readonly class ArticleRepository
{
    public const DOKTYPE = 1766391001;

    public function __construct(
        private ConnectionPool $connectionPool,
        private PageRepository $pageRepository,
        private Context $context,
    ) {}

    /**
     * @return list<array<string, mixed>> overlaid page rows, newest first
     */
    public function findPublished(Site $site, ArticleFilter $filter = new ArticleFilter()): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder->setRestrictions(GeneralUtility::makeInstance(FrontendRestrictionContainer::class));
        $queryBuilder->select('pages.*')->from('pages')
            ->where(
                $queryBuilder->expr()->eq('pages.doktype', $queryBuilder->createNamedParameter(self::DOKTYPE, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('pages.sys_language_uid', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->in('pages.pid', $queryBuilder->createNamedParameter($this->pageIdsOfSite($site), Connection::PARAM_INT_ARRAY)),
            );
        if ($filter->excludePage > 0) {
            $queryBuilder->andWhere($queryBuilder->expr()->neq('pages.uid', $queryBuilder->createNamedParameter($filter->excludePage, Connection::PARAM_INT)));
        }
        if ($filter->topics !== []) {
            $queryBuilder->join('pages', 'sys_category_record_mm', 'mm', (string)$queryBuilder->expr()->and(
                $queryBuilder->expr()->eq('mm.uid_foreign', $queryBuilder->quoteIdentifier('pages.uid')),
                $queryBuilder->expr()->eq('mm.tablenames', $queryBuilder->createNamedParameter('pages')),
                $queryBuilder->expr()->eq('mm.fieldname', $queryBuilder->createNamedParameter('categories')),
                $queryBuilder->expr()->in('mm.uid_local', $queryBuilder->createNamedParameter($filter->topics, Connection::PARAM_INT_ARRAY)),
            ))->groupBy('pages.uid');
        }

        $language = $this->context->getAspect('language');
        $articles = [];
        foreach ($queryBuilder->executeQuery()->fetchAllAssociative() as $row) {
            $this->pageRepository->versionOL('pages', $row);
            if (!is_array($row)) {
                continue;
            }
            $row = $this->pageRepository->getPageOverlay($row, $language);
            // Type and date are checked after both overlays: a workspace version may differ from live.
            if ($row === []
                || !$this->pageRepository->isPageSuitableForLanguage($row, $language)
                || (int)$row['fs_published_at'] > $this->now()
                || ($filter->type !== '' && $row['fs_article_type'] !== $filter->type)
            ) {
                continue;
            }
            $articles[] = $row;
        }
        usort($articles, static fn(array $a, array $b): int => [$b['fs_published_at'], $b['uid']] <=> [$a['fs_published_at'], $a['uid']]);
        return $articles;
    }

    /**
     * Moment at which a list of articles changes without any editorial action.
     */
    public function nextChange(Site $site): ?\DateTimeImmutable
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()->removeAll();
        $next = 0;
        foreach (['fs_published_at', 'starttime', 'endtime'] as $field) {
            $query = clone $queryBuilder;
            $value = (int)$query->select($field)->from('pages')
                ->where(
                    $query->expr()->eq('doktype', $query->createNamedParameter(self::DOKTYPE, Connection::PARAM_INT)),
                    $query->expr()->eq('deleted', $query->createNamedParameter(0, Connection::PARAM_INT)),
                    $query->expr()->eq('t3ver_wsid', $query->createNamedParameter(0, Connection::PARAM_INT)),
                    $query->expr()->gt($field, $query->createNamedParameter($this->now(), Connection::PARAM_INT)),
                    $query->expr()->in('pid', $query->createNamedParameter($this->pageIdsOfSite($site), Connection::PARAM_INT_ARRAY)),
                )
                ->orderBy($field)->setMaxResults(1)->executeQuery()->fetchOne();
            if ($value > 0 && ($next === 0 || $value < $next)) {
                $next = $value;
            }
        }
        return $next === 0 ? null : new \DateTimeImmutable('@' . $next);
    }

    /**
     * @return list<int>
     */
    private function pageIdsOfSite(Site $site): array
    {
        return array_values(array_map(intval(...), $this->pageRepository->getPageIdsRecursive([$site->getRootPageId()], 6)));
    }

    private function now(): int
    {
        return (int)$this->context->getPropertyFromAspect('date', 'timestamp');
    }
}
