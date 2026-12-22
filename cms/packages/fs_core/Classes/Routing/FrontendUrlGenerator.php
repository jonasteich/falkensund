<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Routing;

use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;

/**
 * Builds absolute URLs on the public frontend host outside of page rendering (API, mails, CLI).
 */
final readonly class FrontendUrlGenerator
{
    /**
     * @param array<string, mixed> $parameters
     */
    public function page(Site $site, SiteLanguage $language, int $pageId, array $parameters = []): string
    {
        $uri = $site->getRouter()->generateUri($pageId, ['_language' => $language] + $parameters);
        return $this->toFrontend($site, (string)$uri);
    }

    public function toFrontend(Site $site, string $url): string
    {
        $frontendBase = rtrim((string)($site->getConfiguration()['frontendBase'] ?? ''), '/');
        $apiBase = rtrim((string)$site->getBase(), '/');
        // The host has to end here: "cms.example.org.other.example" is another website.
        if ($frontendBase === '' || !str_starts_with($url, $apiBase) || !in_array(substr($url, strlen($apiBase), 1), ['', '/', '?', '#'], true)) {
            return $url;
        }
        return $frontendBase . substr($url, strlen($apiBase));
    }
}
