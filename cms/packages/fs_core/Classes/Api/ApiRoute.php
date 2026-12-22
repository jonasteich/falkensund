<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Api;

/**
 * Registers a public service method as JSON endpoint below "<site base>/_api/v1".
 * The method receives an ApiRequest and returns an array or a PSR-7 response.
 */
#[\Attribute(\Attribute::TARGET_METHOD)]
final readonly class ApiRoute
{
    /**
     * @param non-empty-list<string> $methods
     * @param string $set site set (or "" for all sites) that must be active, so features do not leak to other websites
     * @param array<string, string> $requirements regular expressions per path parameter
     */
    public function __construct(
        public string $path,
        public string $set = '',
        public array $methods = ['GET'],
        public array $requirements = [],
        public int $rateLimit = 0,
        public string $rateInterval = '10 minutes',
        public int $maxAge = 0,
    ) {}
}
