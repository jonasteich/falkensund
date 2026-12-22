<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Registration;

use TYPO3\CMS\Core\Crypto\HashAlgo;
use TYPO3\CMS\Core\Crypto\HashService;

/**
 * The link in the mail is the only credential of a participant. It is derived, not stored:
 * a leaked database dump does not contain usable links.
 */
final readonly class RegistrationToken
{
    public function __construct(private HashService $hashService) {}

    public function create(Registration $registration): string
    {
        return $registration->uid . '-' . $this->signature($registration);
    }

    public function extractUid(string $token): int
    {
        return preg_match('/^([1-9]\d{0,9})-[0-9a-f]{64}$/', $token, $matches) === 1 ? (int)$matches[1] : 0;
    }

    public function isValid(string $token, Registration $registration): bool
    {
        return hash_equals($this->create($registration), $token);
    }

    private function signature(Registration $registration): string
    {
        return $this->hashService->hmac(
            implode('|', [$registration->uid, $registration->event, $registration->createdAt, $registration->email]),
            self::class,
            HashAlgo::SHA3_256
        );
    }
}
