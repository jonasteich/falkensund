<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Tests\Unit\Routing;

use Falkensund\FsEvents\Routing\MonthAspect;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class MonthAspectTest extends UnitTestCase
{
    #[Test]
    public function onlyMonthsAheadHaveAUrl(): void
    {
        $subject = new MonthAspect();
        $month = static fn(string $offset): string => new \DateTimeImmutable('first day of this month')->modify($offset)->format('Y-m');
        self::assertSame($month('+0 months'), $subject->resolve($month('+0 months')));
        self::assertSame($month('+24 months'), $subject->generate($month('+24 months')));
        self::assertNull($subject->resolve($month('-1 month')));
        self::assertNull($subject->resolve($month('+25 months')));
        self::assertNull($subject->resolve('2026-13'));
        self::assertNull($subject->resolve('2026-1'));
        self::assertNull($subject->resolve("2026-12\n"));
    }
}
