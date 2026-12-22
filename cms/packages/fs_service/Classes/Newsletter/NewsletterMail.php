<?php

declare(strict_types=1);

namespace Falkensund\FsService\Newsletter;

final readonly class NewsletterMail
{
    public function __construct(
        public int $subscription,
        /** "confirm" or "active" */
        public string $type,
    ) {}
}
