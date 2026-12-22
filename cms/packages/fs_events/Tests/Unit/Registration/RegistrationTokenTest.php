<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Tests\Unit\Registration;

use Falkensund\FsEvents\Registration\Registration;
use Falkensund\FsEvents\Registration\RegistrationStatus;
use Falkensund\FsEvents\Registration\RegistrationToken;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Crypto\HashService;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class RegistrationTokenTest extends UnitTestCase
{
    private RegistrationToken $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey'] = str_repeat('a', 96);
        $this->subject = new RegistrationToken(new HashService());
    }

    #[Test]
    public function tokenBelongsToExactlyOneRegistration(): void
    {
        $token = $this->subject->create($this->registration(7));
        self::assertSame(7, $this->subject->extractUid($token));
        self::assertTrue($this->subject->isValid($token, $this->registration(7)));
        self::assertFalse($this->subject->isValid($token, $this->registration(8)));
        self::assertFalse($this->subject->isValid(str_replace('7-', '8-', $token), $this->registration(8)));
    }

    #[Test]
    public function tokenSurvivesChangeOfStatus(): void
    {
        $token = $this->subject->create($this->registration(7));
        self::assertTrue($this->subject->isValid($token, $this->registration(7, RegistrationStatus::Confirmed)));
    }

    #[Test]
    #[DataProvider('malformed')]
    public function malformedTokenHasNoUid(string $token): void
    {
        self::assertSame(0, $this->subject->extractUid($token));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function malformed(): iterable
    {
        $signature = str_repeat('0', 64);
        yield 'empty' => [''];
        yield 'uid only' => ['7'];
        yield 'zero' => ['0-' . $signature];
        yield 'leading zero' => ['07-' . $signature];
        yield 'number too large for the column' => ['99999999999-' . $signature];
        yield 'uppercase' => ['7-' . str_repeat('A', 64)];
    }

    private function registration(int $uid, RegistrationStatus $status = RegistrationStatus::Pending): Registration
    {
        return new Registration($uid, 1, $status, 1, 'Fenna', 'Harms', 'fenna@example.org', 'falkensund', 0, 1700000000, 1700086400, 0);
    }
}
