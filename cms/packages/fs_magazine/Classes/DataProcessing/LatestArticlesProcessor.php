<?php

declare(strict_types=1);

namespace Falkensund\FsMagazine\DataProcessing;

use Falkensund\FsCore\Cache\FrontendCache;
use Falkensund\FsMagazine\Domain\ArticleFilter;
use Falkensund\FsMagazine\Domain\ArticleRepository;
use Falkensund\FsMagazine\Domain\ArticleTeaserFactory;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;

/**
 * Alias "fs-latest-articles": resolves the items of the article teaser module.
 */
final readonly class LatestArticlesProcessor implements DataProcessorInterface
{
    public function __construct(
        private ArticleRepository $articles,
        private ArticleTeaserFactory $teasers,
        private FrontendCache $cache,
    ) {}

    /**
     * @param array<string, mixed> $contentObjectConfiguration
     * @param array<string, mixed> $processorConfiguration
     * @param array<string, mixed> $processedData
     * @return array<string, mixed>
     */
    public function process(ContentObjectRenderer $cObj, array $contentObjectConfiguration, array $processorConfiguration, array $processedData): array
    {
        $as = (string)$cObj->stdWrapValue('as', $processorConfiguration, 'content');
        $content = (array)($processedData[$as] ?? []);
        $request = $cObj->getRequest();
        $this->cache->tagTable($request, 'pages');

        if (($content['mode'] ?? '') !== 'manual') {
            $site = $request->getAttribute('site');
            assert($site instanceof Site);
            $topics = array_values(array_map(static fn(array $topic): int => (int)$topic['id'], (array)($content['topic'] ?? [])));
            $currentPage = (int)($request->getAttribute('frontend.page.information')?->getId() ?? 0);
            $rows = $this->articles->findPublished($site, new ArticleFilter($topics, excludePage: $currentPage));
            $content['articles'] = $this->teasers->fromRows(array_slice($rows, 0, max(1, (int)($content['limit'] ?? 3))), $cObj);
            $this->cache->expireAt($request, $this->articles->nextChange($site));
        }
        unset($content['mode'], $content['limit']);
        $processedData[$as] = $content;
        return $processedData;
    }
}
