<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Mail;

enum RegistrationMailType: string
{
    case Confirm = 'confirm';
    case Confirmed = 'confirmed';
    case Waitlisted = 'waitlisted';
    case Promoted = 'promoted';
    case Cancelled = 'cancelled';
    case Duplicate = 'duplicate';
    case Reminder = 'reminder';
    case EventCancelled = 'event-cancelled';
}
