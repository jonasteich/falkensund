<?php

declare(strict_types=1);

namespace Falkensund\FsService\Authorization;

use Falkensund\FsService\Domain\Model\Meter;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Context\Context;

#[Autoconfigure(public: true)]
final readonly class MeterOwnership
{
    public function __construct(private Context $context) {}

    public function check(Meter $meter): bool
    {
        $userId = (int)$this->context->getPropertyFromAspect('frontend.user', 'id', 0);
        return $userId > 0 && $meter->getOwner() === $userId;
    }
}
