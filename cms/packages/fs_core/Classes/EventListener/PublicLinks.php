<?php

declare(strict_types=1);

namespace Falkensund\FsCore\EventListener;

use Falkensund\FsCore\Routing\FrontendUrlGenerator;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Frontend\Event\AfterLinkIsGeneratedEvent;

/**
 * No link of a page may show the host of the API. EXT:headless converts links with the site of the *linking* page,
 * so links from one site to another (page type "Link") and entries of the sitemap index still have the API host.
 */
#[AsEventListener('falkensund/public-links', after: 'headless/AfterLinkIsGenerated')]
final readonly class PublicLinks
{
    public function __construct(
        private SiteFinder $sites,
        private FrontendUrlGenerator $urls,
    ) {}

    public function __invoke(AfterLinkIsGeneratedEvent $event): void
    {
        $result = $event->getLinkResult();
        $url = $result->getUrl();
        if (!str_starts_with($url, 'http')) {
            return;
        }
        foreach ($this->sites->getAllSites() as $site) {
            $public = $this->urls->toFrontend($site, $url);
            if ($public !== $url) {
                $event->setLinkResult($result->withAttribute('href', $public));
                return;
            }
        }
    }
}
