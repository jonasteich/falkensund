<?php

declare(strict_types=1);

namespace Falkensund\FsMagazine\Domain;

final readonly class ArticleFilter
{
    /**
     * @param list<int> $topics sys_category uids (OR)
     */
    public function __construct(
        public array $topics = [],
        public string $type = '',
        public int $excludePage = 0,
    ) {}
}
