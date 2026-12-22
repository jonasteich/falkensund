<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Registration;

final readonly class Occupancy
{
    public function __construct(
        public int $capacity,
        public int $occupied,
        public int $waiting = 0,
    ) {}

    public function isUnlimited(): bool
    {
        return $this->capacity === 0;
    }

    public function free(): ?int
    {
        return $this->isUnlimited() ? null : max(0, $this->capacity - $this->occupied);
    }

    /**
     * While others are waiting, nobody may overtake them by registering directly.
     */
    public function acceptsDirectly(int $seats): bool
    {
        return $this->isUnlimited() || ($this->waiting === 0 && $this->free() >= $seats);
    }
}
