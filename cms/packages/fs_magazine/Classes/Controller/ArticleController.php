<?php

declare(strict_types=1);

namespace Falkensund\FsMagazine\Controller;

use Falkensund\FsCore\Cache\FrontendCache;
use Falkensund\FsCore\Mvc\JsonController;
use Falkensund\FsMagazine\Domain\ArticleFilter;
use Falkensund\FsMagazine\Domain\ArticleRepository;
use Falkensund\FsMagazine\Domain\ArticleTeaserFactory;
use Falkensund\FsMagazine\Domain\TopicRepository;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Pagination\ArrayPaginator;
use TYPO3\CMS\Core\Site\Entity\Site;

final class ArticleController extends JsonController
{
    public function __construct(
        private readonly ArticleRepository $articles,
        private readonly TopicRepository $topics,
        private readonly ArticleTeaserFactory $teasers,
        private readonly FrontendCache $cache,
    ) {}

    public function listAction(int $topic = 0, int $page = 1): ResponseInterface
    {
        $site = $this->request->getAttribute('site');
        assert($site instanceof Site);
        $this->cache->tagTable($this->request, 'pages');
        $this->cache->tagTable($this->request, 'sys_category');
        $this->cache->expireAt($this->request, $this->articles->nextChange($site));

        $all = $this->articles->findPublished($site);
        $topics = $this->topics->findUsedBy(array_map(static fn(array $row): int => (int)$row['uid'], $all));
        $selected = array_find($topics, static fn(array $candidate): bool => $candidate['id'] === $topic);
        if ($topic > 0 && $selected === null) {
            $this->notFound('Unknown topic');
        }
        $matching = $topic > 0 ? $this->articles->findPublished($site, new ArticleFilter([$topic])) : $all;

        $perPage = max(1, (int)($this->settings['itemsPerPage'] ?? 9));
        $paginator = new ArrayPaginator($matching, max(1, $page), $perPage);
        if ($page < 1 || $page > max(1, $paginator->getNumberOfPages())) {
            // ArrayPaginator silently falls back to the last page. That would create endless duplicate URLs.
            $this->notFound('Page out of range');
        }

        return $this->json([
            'items' => $this->teasers->fromRows(array_values([...$paginator->getPaginatedItems()]), $this->contentObject()),
            'topic' => $selected,
            'topics' => array_map(fn(array $item): array => $item + ['url' => $this->listUrl($item['id'], 1)], $topics),
            'allUrl' => $this->listUrl(0, 1),
            'pagination' => [
                'page' => $page,
                'pages' => max(1, $paginator->getNumberOfPages()),
                'total' => count($matching),
                'previous' => $page > 1 ? $this->listUrl($topic, $page - 1) : null,
                'next' => $page < $paginator->getNumberOfPages() ? $this->listUrl($topic, $page + 1) : null,
            ],
        ]);
    }

    private function listUrl(int $topic, int $page): string
    {
        $arguments = array_filter(['topic' => $topic, 'page' => $page > 1 ? $page : 0]);
        $builder = $this->uriBuilder->reset();
        return $arguments === [] ? $builder->build() : $builder->uriFor('list', $arguments);
    }
}
