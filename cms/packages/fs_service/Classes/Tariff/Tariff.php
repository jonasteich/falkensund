<?php

declare(strict_types=1);

namespace Falkensund\FsService\Tariff;

/**
 * Amounts are integers in hundredths: base price in euro cents, unit price in hundredths of a cent.
 * Floats would add up to visible rounding differences between the offer and the later bill.
 */
final readonly class Tariff
{
    public function __construct(
        public int $basePriceCents,
        public int $unitPriceCentiCents,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(self::hundredths((string)$row['base_price']), self::hundredths((string)$row['unit_price']));
    }

    /**
     * @return int euro cents per year including VAT, rounded half up
     */
    public function yearlyCents(int $consumption): int
    {
        return $this->basePriceCents * 12 + intdiv($this->unitPriceCentiCents * $consumption + 50, 100);
    }

    public function monthlyCents(int $consumption): int
    {
        return intdiv($this->yearlyCents($consumption) + 6, 12);
    }

    private static function hundredths(string $decimal): int
    {
        if (preg_match('/^(\d+)(?:\.(\d{1,2})\d*)?$/', $decimal, $parts) !== 1) {
            throw new \InvalidArgumentException('Not a positive decimal: ' . $decimal, 1766393001);
        }
        return (int)$parts[1] * 100 + (int)str_pad($parts[2] ?? '', 2, '0');
    }
}
