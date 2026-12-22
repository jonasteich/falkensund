<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::registerPlugin(
    'FsService',
    'Portal',
    'fs_service.messages:plugin.portal',
    'content-user',
    'falkensund',
    'fs_service.messages:plugin.portal.description',
);
