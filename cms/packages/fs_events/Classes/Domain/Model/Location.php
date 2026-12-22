<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

/**
 * Read model of the location record type (Content Block "falkensund/location").
 */
class Location extends AbstractEntity
{
    protected string $name = '';
    protected string $street = '';
    protected string $zip = '';
    protected string $city = '';

    public function getName(): string
    {
        return $this->name;
    }

    public function getAddress(): string
    {
        return trim($this->street . ', ' . $this->zip . ' ' . $this->city, ', ');
    }
}
