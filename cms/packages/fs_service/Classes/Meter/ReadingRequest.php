<?php

declare(strict_types=1);

namespace Falkensund\FsService\Meter;

use TYPO3\CMS\Extbase\Attribute\Validate;
use TYPO3\CMS\Extbase\DomainObject\AbstractValueObject;

/**
 * Not "$value": AbstractValueObject::getValue() returns a hash of the object and would hide the property.
 */
final class ReadingRequest extends AbstractValueObject
{
    #[Validate(validator: 'NumberRange', options: ['minimum' => 0, 'maximum' => 99999999])]
    public ?int $amount = null;

    #[Validate(validator: 'RegularExpression', options: ['regularExpression' => '/^\d{4}-\d{2}-\d{2}$/'])]
    public string $readOn = '';
}
