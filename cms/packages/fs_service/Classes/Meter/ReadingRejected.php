<?php

declare(strict_types=1);

namespace Falkensund\FsService\Meter;

final class ReadingRejected extends \DomainException
{
    public const DUPLICATE = 'duplicate-day';
    public const FUTURE = 'future';
    public const TOO_OLD = 'too-old';
    public const INVALID_DATE = 'invalid-date';
    public const TOO_LOW = 'lower-than-previous';
    public const TOO_HIGH = 'higher-than-next';

    public function __construct(public readonly string $reason, public readonly string $field)
    {
        parent::__construct('Reading rejected: ' . $reason, 1766393101);
    }
}
