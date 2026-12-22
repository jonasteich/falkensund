<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Tests\Unit\Calendar;

use Falkensund\FsEvents\Calendar\IcsBuilder;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class IcsBuilderTest extends UnitTestCase
{
    private const array EVENT = ['uid' => 3, 'tstamp' => 1700000000, 'starts_at' => 1700003600, 'ends_at' => 1700007200, 'title' => 'Tag der offenen Tür; Kläranlage, Halle 2', 'teaser' => "Zeile 1\r\nZeile 2", 'state' => 'scheduled'];

    #[Test]
    public function specialCharactersAreEscaped(): void
    {
        $ics = $this->unfold(new IcsBuilder()->build(self::EVENT, 'falkensund'));
        self::assertStringContainsString("\r\nSUMMARY:Tag der offenen Tür\\; Kläranlage\\, Halle 2\r\n", $ics);
        self::assertStringContainsString("\r\nDESCRIPTION:Zeile 1\\nZeile 2\r\n", $ics);
        self::assertStringContainsString("\r\nDTSTART:20231114T231320Z\r\n", $ics);
    }

    #[Test]
    public function linesAreFoldedWithoutBreakingCharacters(): void
    {
        $title = str_repeat('Größenänderung ', 20);
        $ics = new IcsBuilder()->build(['title' => $title] + self::EVENT, 'falkensund');
        foreach (explode("\r\n", $ics) as $line) {
            self::assertLessThanOrEqual(75, strlen($line));
            self::assertTrue(mb_check_encoding($line, 'UTF-8'));
        }
        self::assertStringContainsString('SUMMARY:' . $title, $this->unfold($ics));
    }

    #[Test]
    public function cancelledEventIsMarked(): void
    {
        self::assertStringContainsString("\r\nSTATUS:CANCELLED\r\n", new IcsBuilder()->build(['state' => 'cancelled'] + self::EVENT, 'falkensund'));
    }

    private function unfold(string $ics): string
    {
        return str_replace("\r\n ", '', $ics);
    }
}
