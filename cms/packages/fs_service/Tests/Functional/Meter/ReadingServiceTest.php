<?php

declare(strict_types=1);

namespace Falkensund\FsService\Tests\Functional\Meter;

use Falkensund\FsCore\Tests\Functional\ExtensionTestCase;
use Falkensund\FsService\Meter\ReadingRejected;
use Falkensund\FsService\Meter\ReadingService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class ReadingServiceTest extends ExtensionTestCase
{
    private ReadingService $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->getConnectionPool()->getConnectionForTable('tx_fsservice_meter')->insert('tx_fsservice_meter', ['uid' => 1, 'pid' => 1]);
        $this->subject = $this->get(ReadingService::class);
        $this->subject->submit(1, 1, 1000, self::day(-40));
        $this->subject->submit(1, 1, 1100, self::day(-30));
    }

    #[Test]
    #[DataProvider('rejected')]
    public function implausibleReadingIsRejected(int $value, string $day, string $reason): void
    {
        $this->expectExceptionMessage($reason);
        $this->subject->submit(1, 1, $value, $day);
    }

    /**
     * @return iterable<string, array{int, string, string}>
     */
    public static function rejected(): iterable
    {
        yield 'meters do not run backwards' => [1099, self::day(-1), ReadingRejected::TOO_LOW];
        yield 'late entry above the next value' => [1101, self::day(-35), ReadingRejected::TOO_HIGH];
        yield 'second value on one day' => [1100, self::day(-30), ReadingRejected::DUPLICATE];
        yield 'tomorrow' => [1200, self::day(1), ReadingRejected::FUTURE];
        yield 'too old' => [900, self::day(-91), ReadingRejected::TOO_OLD];
        yield 'day that does not exist' => [1200, '2026-02-30', ReadingRejected::INVALID_DATE];
        yield 'other format' => [1200, '01.12.2026', ReadingRejected::INVALID_DATE];
    }

    #[Test]
    public function unusualConsumptionIsAcceptedButChecked(): void
    {
        self::assertSame(['needsReview' => false], $this->subject->submit(1, 1, 1300, self::day(-10)));
        self::assertSame(['needsReview' => true], $this->subject->submit(1, 1, 9000, self::day(0)));
        self::assertSame([9000, 1300, 1100, 1000], array_column($this->subject->history(1), 'value'));
    }

    private static function day(int $offset): string
    {
        return date('Y-m-d', time() + $offset * 86400);
    }
}
