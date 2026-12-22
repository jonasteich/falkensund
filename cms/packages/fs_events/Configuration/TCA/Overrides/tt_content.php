<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

$plugins = [
    'Calendar' => ['content-calendar', ''],
    'Teaser' => ['content-calendar', 'FILE:EXT:fs_events/Configuration/FlexForms/Teaser.xml'],
];
foreach ($plugins as $plugin => [$icon, $flexForm]) {
    $key = strtolower($plugin);
    ExtensionUtility::registerPlugin(
        'FsEvents',
        $plugin,
        'fs_events.messages:plugin.' . $key,
        $icon,
        'falkensund',
        'fs_events.messages:plugin.' . $key . '.description',
        $flexForm,
    );
}

// Self service page behind the links in the mails. Rendered by the frontend, data comes from the API.
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addRecordType(
    [
        'label' => 'fs_events.messages:plugin.manage',
        'description' => 'fs_events.messages:plugin.manage.description',
        'value' => 'fsevents_manage',
        'icon' => 'content-form',
        'group' => 'falkensund',
    ],
    '--div--;core.form.tabs:general, --palette--;;general, header, bodytext;fs_events.messages:plugin.manage.text, --div--;core.form.tabs:language, --palette--;;language, --div--;core.form.tabs:access, --palette--;;hidden, --palette--;;access',
);
