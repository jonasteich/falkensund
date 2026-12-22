<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Routing;

use TYPO3\CMS\Core\Routing\Aspect\StaticMappableAspectInterface;

/**
 * "2027-03" in URLs. Static, so no cHash is needed – therefore the number of accepted values must stay small:
 * the current month and the two years after it.
 */
final readonly class MonthAspect implements StaticMappableAspectInterface
{
    private const MONTHS = 24;

    public function generate(string $value): ?string
    {
        return $this->accept($value);
    }

    public function resolve(string $value): ?string
    {
        return $this->accept($value);
    }

    private function accept(string $value): ?string
    {
        if (preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/D', $value, $parts) !== 1) {
            return null;
        }
        $now = new \DateTimeImmutable();
        $distance = ((int)$parts[1] - (int)$now->format('Y')) * 12 + (int)$parts[2] - (int)$now->format('n');
        return $distance >= 0 && $distance <= self::MONTHS ? $value : null;
    }
}
