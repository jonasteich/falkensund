<?php

declare(strict_types=1);

namespace Falkensund\FsSearch\Api;

use ApacheSolrForTypo3\Solr\NoSolrConnectionFoundException;
use ApacheSolrForTypo3\Solr\System\Solr\SolrCommunicationException;
use Falkensund\FsCore\Api\ApiProblem;
use Falkensund\FsCore\Api\ApiRequest;
use Falkensund\FsCore\Api\ApiRoute;
use Falkensund\FsSearch\Query\SearchIndex;
use Psr\Log\LoggerInterface;

final readonly class SearchApi
{
    private const PER_PAGE = 10;
    private const MAX_PAGE = 50;

    public function __construct(private SearchIndex $index, private LoggerInterface $logger) {}

    /**
     * @return array<string, mixed>
     */
    #[ApiRoute('search', set: 'falkensund/search', rateLimit: 120)]
    public function search(ApiRequest $request): array
    {
        $term = $this->term($request);
        $kind = $request->query('kind');
        if ($kind !== '' && !in_array($kind, SearchIndex::KINDS, true)) {
            throw ApiProblem::validation(['kind' => ['invalid']]);
        }
        $page = filter_var($request->query('page', '1'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => self::MAX_PAGE]]);
        if ($page === false) {
            throw ApiProblem::validation(['page' => ['range']]);
        }
        $found = $this->guard(fn(): array => $this->index->search(
            $request->site,
            $request->language,
            $term,
            $kind,
            ($page - 1) * self::PER_PAGE,
            self::PER_PAGE
        ));
        return ['query' => $term, 'page' => $page, 'pages' => min(self::MAX_PAGE, (int)ceil($found['total'] / self::PER_PAGE)), ...$found];
    }

    /**
     * @return array<string, mixed>
     */
    #[ApiRoute('search/suggest', set: 'falkensund/search', rateLimit: 300)]
    public function suggest(ApiRequest $request): array
    {
        $term = $this->term($request);
        return ['suggestions' => $this->guard(fn(): array => $this->index->suggest($request->site, $request->language, $term, 6))];
    }

    private function term(ApiRequest $request): string
    {
        $term = trim($request->query('q'));
        if (mb_strlen($term) < 2 || mb_strlen($term) > 100 || preg_match('/[\p{L}\p{N}]/u', $term) !== 1) {
            throw ApiProblem::validation(['q' => ['length']]);
        }
        return $term;
    }

    /**
     * @template T
     * @param \Closure(): T $query
     * @return T
     */
    private function guard(\Closure $query): mixed
    {
        try {
            return $query();
        } catch (SolrCommunicationException|NoSolrConnectionFoundException $exception) {
            $this->logger->error('Search index not reachable', ['exception' => $exception]);
            throw new ApiProblem(503, 'search-unavailable', headers: ['Retry-After' => '60']);
        }
    }
}
