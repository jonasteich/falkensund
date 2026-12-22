<?php

declare(strict_types=1);

namespace Falkensund\FsService\Newsletter;

final readonly class Subscription
{
    /**
     * @param list<string> $topics
     */
    public function __construct(
        public int $uid,
        public string $email,
        public string $status,
        public array $topics,
        public string $site,
        public int $language,
        public int $expiresAt,
        public string $nonce,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int)$row['uid'],
            (string)$row['email'],
            (string)$row['status'],
            array_values(array_filter(explode(',', (string)$row['topics']))),
            (string)$row['site'],
            (int)$row['language'],
            (int)$row['expires_at'],
            (string)$row['nonce'],
        );
    }
}
