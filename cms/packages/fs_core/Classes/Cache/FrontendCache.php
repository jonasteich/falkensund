<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Cache;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Cache\CacheDataCollectorInterface;
use TYPO3\CMS\Core\Cache\CacheTag;

/**
 * Ties the page cache of the current request to records and to points in time.
 */
final readonly class FrontendCache
{
    public function tagRecord(ServerRequestInterface $request, string $table, int $uid): void
    {
        $this->collector($request)?->addCacheTags(new CacheTag($table . '_' . $uid));
    }

    public function tagTable(ServerRequestInterface $request, string $table): void
    {
        $this->collector($request)?->addCacheTags(new CacheTag($table));
    }

    /**
     * The page must be rendered again as soon as the nearest future moment is reached.
     */
    public function expireAt(ServerRequestInterface $request, ?\DateTimeInterface ...$moments): void
    {
        $now = time();
        $seconds = [];
        foreach ($moments as $moment) {
            if ($moment !== null && $moment->getTimestamp() > $now) {
                $seconds[] = $moment->getTimestamp() - $now;
            }
        }
        if ($seconds !== []) {
            $this->collector($request)?->restrictMaximumLifetime(min($seconds));
        }
    }

    private function collector(ServerRequestInterface $request): ?CacheDataCollectorInterface
    {
        $collector = $request->getAttribute('frontend.cache.collector');
        return $collector instanceof CacheDataCollectorInterface ? $collector : null;
    }
}
