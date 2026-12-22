<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Registration;

final class RegistrationException extends \DomainException
{
    public const CLOSED = 'closed';
    public const FULL = 'full';
    public const TOO_MANY_SEATS = 'too-many-seats';
    public const LINK_EXPIRED = 'link-expired';
    public const UNKNOWN = 'unknown';

    public function __construct(public readonly string $reason)
    {
        parent::__construct('Registration rejected: ' . $reason, 1766392001);
    }
}
