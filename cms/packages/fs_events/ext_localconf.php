<?php

declare(strict_types=1);

use Falkensund\FsEvents\Controller\EventController;
use Falkensund\FsEvents\Mail\RegistrationMail;
use Falkensund\FsEvents\Routing\MonthAspect;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
    'FsEvents',
    'Calendar',
    [EventController::class => 'list, show, register, calendar'],
    [EventController::class => 'register, calendar'],
);
ExtensionUtility::configurePlugin('FsEvents', 'Teaser', [EventController::class => 'teaser']);

$GLOBALS['TYPO3_CONF_VARS']['MAIL']['templateRootPaths'][1766392] = 'EXT:fs_events/Resources/Private/Templates/Email/';

// Mails leave the request through the database queue: "typo3 messenger:consume doctrine"
$GLOBALS['TYPO3_CONF_VARS']['SYS']['messenger']['routing'][RegistrationMail::class] = 'doctrine';

$GLOBALS['TYPO3_CONF_VARS']['SYS']['routing']['aspects']['FsEventsMonth'] = MonthAspect::class;
