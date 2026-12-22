<?php

declare(strict_types=1);

namespace Falkensund\FsSearch\Query;

use ApacheSolrForTypo3\Solr\ConnectionManager;
use ApacheSolrForTypo3\Solr\Domain\Search\Query\SearchQuery;
use ApacheSolrForTypo3\Solr\Domain\Site\SiteHashService;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;

/**
 * Reads the index without the Extbase plugin of EXT:solr, which needs a rendered page and answers in HTML.
 * Every query carries three filters: site, access groups of the current visitor, end of visibility.
 */
final readonly class SearchIndex
{
    public const KINDS = ['page', 'article', 'campaign', 'event'];
    // Private use characters: cannot occur in editorial text, need no HTML in the API.
    private const MARK_START = "\u{E000}";
    private const MARK_END = "\u{E001}";

    public function __construct(
        private ConnectionManager $connections,
        private SiteHashService $siteHash,
        private Context $context,
    ) {}

    /**
     * @return array{total: int, facets: array<string, int>, results: list<array<string, mixed>>, suggestion: ?string}
     */
    public function search(Site $site, SiteLanguage $language, string $term, string $kind, int $offset, int $limit): array
    {
        $query = $this->query($site, $this->escape($term));
        $query->setStart($offset)->setRows($limit)->setFields('id,title,url,kind_stringS,startsAt_dateS,abstract');
        $query->addParam('qf', 'title^10 tagsH2H3^4 abstract^3 content^2 keywords^3 title_textEdgeNgramS^1');
        $query->addParam('hl', 'true');
        $query->addParam('hl.fl', 'content');
        $query->addParam('hl.snippets', '1');
        $query->addParam('hl.fragsize', '180');
        $query->addParam('hl.tag.pre', self::MARK_START);
        $query->addParam('hl.tag.post', self::MARK_END);
        $query->addParam('spellcheck', 'true');
        $query->addParam('spellcheck.collate', 'true');
        $query->addParam('facet', 'true');
        $query->addParam('facet.field', '{!ex=kind}kind_stringS');
        if ($kind !== '') {
            $query->createFilterQuery('kind')->setQuery('kind_stringS:' . $kind)->addTag('kind');
        }
        $data = $this->execute($site, $language, $query);

        $facets = array_fill_keys(self::KINDS, 0);
        $flat = $data['facet_counts']['facet_fields']['kind_stringS'] ?? [];
        // Solr returns [name, count, …] or {name: count}, depending on json.nl
        foreach (array_is_list($flat) ? array_column(array_chunk($flat, 2), 1, 0) : $flat as $name => $count) {
            if (isset($facets[$name])) {
                $facets[$name] = (int)$count;
            }
        }
        $results = [];
        foreach ($data['response']['docs'] ?? [] as $document) {
            $results[] = [
                'title' => $document['title'] ?? '',
                'href' => $document['url'] ?? '',
                'kind' => $document['kind_stringS'] ?? 'page',
                'startsAt' => $document['startsAt_dateS'] ?? null,
                'excerpt' => $this->segments($data['highlighting'][$document['id'] ?? '']['content'][0] ?? '', $document['abstract'] ?? ''),
            ];
        }
        $total = (int)($data['response']['numFound'] ?? 0);
        return [
            'total' => $total,
            'facets' => $facets,
            'results' => $results,
            'suggestion' => $total === 0 ? $this->collation($data['spellcheck']['collations'] ?? []) : null,
        ];
    }

    /**
     * @return list<array{title: string, href: string, kind: string}>
     */
    public function suggest(Site $site, SiteLanguage $language, string $term, int $limit): array
    {
        $query = $this->query($site, $this->escape($term));
        $query->setRows($limit)->setFields('title,url,kind_stringS');
        $query->addParam('qf', 'title_textEdgeNgramS^5 title^2');
        $query->addParam('mm', '100%');
        return array_map(static fn(array $document): array => [
            'title' => (string)($document['title'] ?? ''),
            'href' => (string)($document['url'] ?? ''),
            'kind' => (string)($document['kind_stringS'] ?? 'page'),
        ], array_values($this->execute($site, $language, $query)['response']['docs'] ?? []));
    }

    private function query(Site $site, string $term): SearchQuery
    {
        $query = new SearchQuery();
        $query->setQuery($term);
        $groups = array_unique([0, ...array_map(intval(...), $this->context->getPropertyFromAspect('frontend.user', 'groupIds', []))]);
        sort($groups);
        $query->createFilterQuery('siteHash')->setQuery('siteHash:"' . $this->siteHash->getSiteHash($site) . '"');
        $query->createFilterQuery('access')->setQuery('{!typo3access}' . implode(',', $groups));
        $query->createFilterQuery('visible')->setQuery('*:* -visibleUntil_dateS:[* TO NOW/MINUTE]');
        return $query;
    }

    /**
     * Visitors type words, not Lucene syntax: operators and field names lose their meaning.
     */
    private function escape(string $term): string
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($term), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return implode(' ', array_slice($words, 0, 12));
    }

    /**
     * @return array<string, mixed>
     */
    private function execute(Site $site, SiteLanguage $language, SearchQuery $query): array
    {
        $response = $this->connections->getConnectionByTypo3Site($site, $language->getLanguageId())->getReadService()->search($query);
        return json_decode((string)$response->getRawResponse(), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @return list<array{text: string, match: bool}>
     */
    private function segments(string $highlighted, string $fallback): array
    {
        if ($highlighted === '') {
            return $fallback === '' ? [] : [['text' => $fallback, 'match' => false]];
        }
        $segments = [];
        foreach (preg_split('/(' . self::MARK_START . '.*?' . self::MARK_END . ')/u', $highlighted, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
            $segments[] = [
                'text' => str_replace([self::MARK_START, self::MARK_END], '', $part),
                'match' => str_starts_with($part, self::MARK_START),
            ];
        }
        return $segments;
    }

    /**
     * @param array<int|string, mixed> $collations
     */
    private function collation(array $collations): ?string
    {
        $value = $collations['collation'] ?? $collations[1] ?? null;
        return is_string($value) && $value !== '' ? $value : null;
    }
}
