<?php

declare(strict_types=1);

namespace Falkensund\FsMagazine\Feed;

use Falkensund\FsCore\Cache\FrontendCache;
use Falkensund\FsCore\Routing\FrontendUrlGenerator;
use Falkensund\FsMagazine\Domain\ArticleRepository;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Attribute\AsAllowedCallable;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;

#[Autoconfigure(public: true)]
final readonly class RssFeed
{
    private const MAX_ITEMS = 30;

    public function __construct(
        private ArticleRepository $articles,
        private FrontendUrlGenerator $urls,
        private FrontendCache $cache,
    ) {}

    /**
     * @param array<string, mixed> $configuration
     */
    #[AsAllowedCallable]
    public function render(string $content, array $configuration, ServerRequestInterface $request): string
    {
        $site = $request->getAttribute('site');
        $language = $request->getAttribute('language');
        assert($site instanceof Site && $language instanceof SiteLanguage);
        $this->cache->tagTable($request, 'pages');
        $this->cache->expireAt($request, $this->articles->nextChange($site));

        $writer = new \XMLWriter();
        $writer->openMemory();
        $writer->startDocument('1.0', 'UTF-8');
        $writer->startElement('rss');
        $writer->writeAttribute('version', '2.0');
        $writer->startElement('channel');
        $writer->writeElement('title', $language->getWebsiteTitle() ?: (string)($site->getConfiguration()['websiteTitle'] ?? ''));
        $writer->writeElement('link', $this->urls->page($site, $language, $site->getRootPageId()));
        $writer->writeElement('description', $language->getWebsiteTitle());
        $writer->writeElement('language', $language->getLocale()->getName());
        foreach (array_slice($this->articles->findPublished($site), 0, self::MAX_ITEMS) as $row) {
            $url = $this->urls->page($site, $language, (int)$row['uid']);
            $writer->startElement('item');
            $writer->writeElement('title', (string)$row['title']);
            $writer->writeElement('link', $url);
            $writer->writeElement('guid', $url);
            $writer->writeElement('pubDate', date(DATE_RSS, (int)$row['fs_published_at']));
            $writer->writeElement('description', (string)$row['abstract']);
            $writer->endElement();
        }
        $writer->endElement();
        $writer->endElement();
        return $writer->outputMemory();
    }
}
