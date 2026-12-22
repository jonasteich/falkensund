<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Domain;

final readonly class EventDemand
{
    public function __construct(
        public int $category = 0,
        public ?\DateTimeImmutable $month = null,
    ) {}

    public static function fromArguments(int $category, string $month): self
    {
        if ($month === '') {
            return new self($category);
        }
        if (preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $month) !== 1) {
            throw new \InvalidArgumentException('Invalid month', 1766392010);
        }
        return new self($category, new \DateTimeImmutable($month . '-01 00:00:00'));
    }
}
