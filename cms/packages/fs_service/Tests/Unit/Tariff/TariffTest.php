<?php

declare(strict_types=1);

namespace Falkensund\FsService\Tests\Unit\Tariff;

use Falkensund\FsService\Tariff\Tariff;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class TariffTest extends UnitTestCase
{
    /**
     * @return iterable<string, array{string, string, int, int, int}>
     */
    public static function prices(): iterable
    {
        yield 'round numbers' => ['10.00', '30.00', 1000, 42000, 3500];
        yield 'half a cent is rounded up' => ['0.00', '0.50', 1, 1, 0];
        yield 'less than half a cent is rounded down' => ['0.00', '0.49', 1, 0, 0];
        yield 'no consumption leaves the base price' => ['12.90', '31.47', 0, 15480, 1290];
        yield 'no float noise' => ['8.95', '29.95', 3500, 115565, 9630];
        yield 'one decimal place' => ['9.5', '28.1', 100, 14210, 1184];
        yield 'integers' => ['9', '28', 100, 13600, 1133];
    }

    #[Test]
    #[DataProvider('prices')]
    public function pricesAreExact(string $base, string $unit, int $consumption, int $yearly, int $monthly): void
    {
        $tariff = Tariff::fromRow(['base_price' => $base, 'unit_price' => $unit]);
        self::assertSame([$yearly, $monthly], [$tariff->yearlyCents($consumption), $tariff->monthlyCents($consumption)]);
    }

    #[Test]
    #[DataProvider('invalidPrices')]
    public function invalidPriceIsNotSilentlyZero(string $price): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Tariff::fromRow(['base_price' => $price, 'unit_price' => '1.00']);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function invalidPrices(): iterable
    {
        yield [''];
        yield ['-1.00'];
        yield ['1,50'];
        yield ['1e3'];
    }
}
