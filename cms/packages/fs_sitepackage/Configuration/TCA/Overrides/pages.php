<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') || die();

ExtensionManagementUtility::addTcaSelectItemGroup('pages', 'doktype', 'falkensund', 'fs_sitepackage.messages:group.pagetypes', 'after:default');
