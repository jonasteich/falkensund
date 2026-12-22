<?php

declare(strict_types=1);

namespace Falkensund\FsService\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

class Meter extends AbstractEntity
{
    protected string $number = '';
    protected string $commodity = 'power';
    protected int $owner = 0;
    protected string $address = '';

    public function getNumber(): string
    {
        return $this->number;
    }

    public function getCommodity(): string
    {
        return $this->commodity;
    }

    public function getOwner(): int
    {
        return $this->owner;
    }

    public function getAddress(): string
    {
        return $this->address;
    }
}
