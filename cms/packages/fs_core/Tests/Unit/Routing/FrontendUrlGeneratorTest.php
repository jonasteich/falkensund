<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Tests\Unit\Routing;

use Falkensund\FsCore\Routing\FrontendUrlGenerator;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class FrontendUrlGeneratorTest extends UnitTestCase
{
    #[Test]
    public function onlyTheApiHostIsReplaced(): void
    {
        $site = new Site('test', 1, ['base' => 'https://cms.example.org/', 'frontendBase' => 'https://www.example.org/', 'languages' => []]);
        $subject = new FrontendUrlGenerator();
        self::assertSame('https://www.example.org/a?b=1#c', $subject->toFrontend($site, 'https://cms.example.org/a?b=1#c'));
        self::assertSame('https://www.example.org', $subject->toFrontend($site, 'https://cms.example.org'));
        self::assertSame('https://cms.example.org.evil.example/a', $subject->toFrontend($site, 'https://cms.example.org.evil.example/a'));
        self::assertSame('https://other.example/a', $subject->toFrontend($site, 'https://other.example/a'));
        self::assertSame('/a', $subject->toFrontend($site, '/a'));
    }
}
