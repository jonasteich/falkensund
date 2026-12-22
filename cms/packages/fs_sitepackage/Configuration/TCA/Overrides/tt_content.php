<?php

declare(strict_types=1);

use B13\Container\Tca\ContainerConfiguration;
use B13\Container\Tca\Registry;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

defined('TYPO3') || die();

(static function (): void {
    $labels = 'fs_sitepackage.messages:';
    ExtensionManagementUtility::addTcaSelectItemGroup('tt_content', 'CType', 'falkensund', $labels . 'group.modules', 'before:default');
    ExtensionManagementUtility::addTcaSelectItemGroup('tt_content', 'CType', 'fs_container', $labels . 'group.container', 'after:falkensund');

    $column = static fn(string $name, int $colPos): array => [
        'name' => $labels . 'container.column.' . $name,
        'colPos' => $colPos,
        // no containers in containers: keeps the nesting readable for editors and for the frontend grid
        'disallowedContentTypes' => 'fs_columns_2,fs_columns_3,fs_section,fs_stage',
    ];
    $registry = GeneralUtility::makeInstance(Registry::class);
    $containers = [
        'fs_columns_2' => [[$column('left', 201), $column('right', 202)]],
        'fs_columns_3' => [[$column('left', 201), $column('center', 202), $column('right', 203)]],
        'fs_section' => [[$column('content', 201)]],
    ];
    foreach ($containers as $cType => $grid) {
        $registry->configureContainer(
            (new ContainerConfiguration($cType, $labels . 'container.' . $cType, $labels . 'container.' . $cType . '.description', $grid))
                ->setIcon($cType === 'fs_section' ? 'content-panel' : 'content-container-columns-' . substr($cType, -1))
                ->setGroup('fs_container')
        );
    }
    ExtensionManagementUtility::addToAllTCAtypes('tt_content', 'fs_tone', 'fs_section', 'after:header');
})();
