<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Registration;

final readonly class Registration
{
    public function __construct(
        public int $uid,
        public int $event,
        public RegistrationStatus $status,
        public int $seats,
        public string $firstName,
        public string $lastName,
        public string $email,
        public string $site,
        public int $language,
        public int $createdAt,
        public int $expiresAt,
        public int $waitingSince,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int)$row['uid'],
            (int)$row['event'],
            RegistrationStatus::from((string)$row['status']),
            (int)$row['seats'],
            (string)$row['first_name'],
            (string)$row['last_name'],
            (string)$row['email'],
            (string)$row['site'],
            (int)$row['language'],
            (int)$row['crdate'],
            (int)$row['expires_at'],
            (int)$row['waiting_since'],
        );
    }

    /**
     * Pending registrations reserve their seats only until the confirmation link expires.
     */
    public function isOverdue(int $now): bool
    {
        return $this->status === RegistrationStatus::Pending && $this->expiresAt <= $now;
    }
}
