<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Api;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;

final readonly class ApiRequest
{
    /**
     * @param array<string, string> $attributes path parameters
     * @param array<string, mixed> $body decoded JSON body
     */
    public function __construct(
        public ServerRequestInterface $http,
        public Site $site,
        public SiteLanguage $language,
        public array $attributes = [],
        public array $body = [],
    ) {}

    public function query(string $name, string $default = ''): string
    {
        $value = $this->http->getQueryParams()[$name] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }

    public function input(string $name, string $default = ''): string
    {
        $value = $this->body[$name] ?? $default;
        return is_scalar($value) ? trim((string)$value) : $default;
    }

    public function flag(string $name): bool
    {
        return filter_var($this->body[$name] ?? false, FILTER_VALIDATE_BOOL);
    }
}
