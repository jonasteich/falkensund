<?php

declare(strict_types=1);

use Falkensund\FsService\Controller\PortalController;
use Falkensund\FsService\Newsletter\NewsletterMail;
use Falkensund\FsService\Outage\OutageChanged;
use Falkensund\FsService\Outage\OutageDataHandlerHook;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
    'FsService',
    'Portal',
    [PortalController::class => 'dashboard, saveReading'],
    [PortalController::class => 'dashboard, saveReading'],
);

$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass']['fs_service'] = OutageDataHandlerHook::class;
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processCmdmapClass']['fs_service'] = OutageDataHandlerHook::class;
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['templateRootPaths'][1766393] = 'EXT:fs_service/Resources/Private/Templates/Email/';
$GLOBALS['TYPO3_CONF_VARS']['SYS']['messenger']['routing'][NewsletterMail::class] = 'doctrine';
// Webhooks too: with the default (synchronous) transport a slow or broken receiver blocks saving an outage.
$GLOBALS['TYPO3_CONF_VARS']['SYS']['messenger']['routing'][OutageChanged::class] = 'doctrine';
