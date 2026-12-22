<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::registerPlugin(
    'FsMagazine',
    'List',
    'fs_magazine.messages:plugin.list',
    'content-news',
    'falkensund',
    'fs_magazine.messages:plugin.list.description',
);
