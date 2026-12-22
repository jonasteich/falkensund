<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

ExtensionManagementUtility::addTCAcolumns('sys_category', [
    'fs_slug' => [
        'label' => 'fs_magazine.messages:category.slug',
        'config' => [
            'type' => 'slug',
            'generatorOptions' => ['fields' => ['title'], 'replacements' => ['/' => '-']],
            'fallbackCharacter' => '-',
            'eval' => 'unique',
            'prependSlash' => false,
        ],
    ],
]);
ExtensionManagementUtility::addToAllTCAtypes('sys_category', 'fs_slug', '', 'after:title');
