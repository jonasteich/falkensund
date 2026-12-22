<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Tests\Unit\Serializer;

use Falkensund\FsCore\Serializer\FieldName;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class FieldNameTest extends UnitTestCase
{
    #[Test]
    public function columnsBecomeContractKeys(): void
    {
        self::assertSame('header', FieldName::toJsonKey('header'));
        self::assertSame('navHide', FieldName::toJsonKey('nav_hide'));
        self::assertSame('teaserImage', FieldName::toJsonKey('fs_teaser_image'));
    }
}
