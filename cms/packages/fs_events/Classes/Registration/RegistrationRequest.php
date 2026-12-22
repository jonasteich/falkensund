<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Registration;

use TYPO3\CMS\Extbase\Attribute\Validate;
use TYPO3\CMS\Extbase\DomainObject\AbstractValueObject;

/**
 * Transfer object of the public registration form. Validated by Extbase.
 */
final class RegistrationRequest extends AbstractValueObject
{
    #[Validate(validator: 'NotEmpty')]
    #[Validate(validator: 'StringLength', options: ['maximum' => 80])]
    public string $firstName = '';

    #[Validate(validator: 'NotEmpty')]
    #[Validate(validator: 'StringLength', options: ['maximum' => 80])]
    public string $lastName = '';

    #[Validate(validator: 'NotEmpty')]
    #[Validate(validator: 'EmailAddress')]
    public string $email = '';

    #[Validate(validator: 'NumberRange', options: ['minimum' => 1, 'maximum' => 20])]
    public int $seats = 1;

    #[Validate(validator: 'StringLength', options: ['maximum' => 500])]
    public string $note = '';

    #[Validate(validator: 'Boolean', options: ['is' => true])]
    public bool $privacyAccepted = false;
}
