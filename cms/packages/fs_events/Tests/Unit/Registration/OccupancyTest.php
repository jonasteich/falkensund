<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Tests\Unit\Registration;

use Falkensund\FsEvents\Registration\Occupancy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class OccupancyTest extends UnitTestCase
{
    /**
     * @return iterable<string, array{Occupancy, int, ?int, bool}>
     */
    public static function situations(): iterable
    {
        yield 'enough seats' => [new Occupancy(10, 4), 6, 6, true];
        yield 'one seat short' => [new Occupancy(10, 5), 6, 5, false];
        yield 'nobody overtakes the waiting list' => [new Occupancy(10, 5, 1), 1, 5, false];
        yield 'capacity 0 means unlimited' => [new Occupancy(0, 5000), 20, null, true];
        yield 'capacity reduced below the bookings' => [new Occupancy(5, 8), 1, 0, false];
    }

    #[Test]
    #[DataProvider('situations')]
    public function seats(Occupancy $occupancy, int $seats, ?int $free, bool $accepted): void
    {
        self::assertSame($free, $occupancy->free());
        self::assertSame($accepted, $occupancy->acceptsDirectly($seats));
    }
}
