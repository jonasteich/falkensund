<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Mail;

/**
 * Messenger message. Carries identifiers only, so no personal data ends up in the queue table.
 */
final readonly class RegistrationMail
{
    public function __construct(
        public int $registration,
        public RegistrationMailType $type,
    ) {}
}
