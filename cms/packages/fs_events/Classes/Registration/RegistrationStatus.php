<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Registration;

enum RegistrationStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Waitlisted = 'waitlisted';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function isActive(): bool
    {
        return in_array($this, [self::Pending, self::Confirmed, self::Waitlisted], true);
    }
}
