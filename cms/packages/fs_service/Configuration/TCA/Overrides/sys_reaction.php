<?php

declare(strict_types=1);

use Falkensund\FsService\Reaction\ReportOutageReaction;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

ExtensionManagementUtility::addTcaSelectItem('sys_reaction', 'reaction_type', [
    'label' => ReportOutageReaction::getDescription(),
    'value' => ReportOutageReaction::getType(),
    'icon' => ReportOutageReaction::getIconIdentifier(),
]);
$GLOBALS['TCA']['sys_reaction']['types'][ReportOutageReaction::getType()] = [
    'showitem' => '
        --div--;core.form.tabs:general, --palette--;;config, impersonate_user, storage_pid,
        --div--;core.form.tabs:access, --palette--;;access,
    ',
];
