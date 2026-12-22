<?php

declare(strict_types=1);

$l = 'fs_service.messages:tariff.';
$commodities = array_map(
    static fn(string $key): array => ['label' => 'fs_service.messages:commodity.' . $key, 'value' => $key],
    ['power', 'gas', 'heat', 'water']
);

return [
    'ctrl' => [
        'title' => 'fs_service.messages:tariff',
        'label' => 'name',
        'label_alt' => 'commodity,valid_from',
        'label_alt_force' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'sortby' => 'sorting',
        // Price changes are prepared and approved in a workspace.
        'versioningWS' => true,
        'origUid' => 't3_origuid',
        'languageField' => 'sys_language_uid',
        'transOrigPointerField' => 'l10n_parent',
        'transOrigDiffSourceField' => 'l10n_diffsource',
        'translationSource' => 'l10n_source',
        'enablecolumns' => ['disabled' => 'hidden'],
        'typeicon_classes' => ['default' => 'content-table'],
        'groupName' => 'falkensund',
    ],
    'columns' => [
        'name' => ['label' => $l . 'name', 'l10n_mode' => 'prefixLangTitle', 'config' => ['type' => 'input', 'max' => 100, 'required' => true, 'eval' => 'trim']],
        'commodity' => ['label' => 'fs_service.messages:commodity', 'l10n_mode' => 'exclude', 'config' => ['type' => 'select', 'renderType' => 'selectSingle', 'items' => $commodities, 'default' => 'power']],
        'description' => ['label' => $l . 'description', 'config' => ['type' => 'text', 'rows' => 3, 'max' => 400]],
        'features' => ['label' => $l . 'features', 'config' => ['type' => 'text', 'rows' => 4]],
        'base_price' => ['label' => $l . 'base_price', 'l10n_mode' => 'exclude', 'config' => ['type' => 'number', 'format' => 'decimal', 'required' => true, 'range' => ['lower' => 0], 'default' => 0]],
        'unit_price' => ['label' => $l . 'unit_price', 'l10n_mode' => 'exclude', 'config' => ['type' => 'number', 'format' => 'decimal', 'required' => true, 'range' => ['lower' => 0], 'default' => 0]],
        'valid_from' => ['label' => $l . 'valid_from', 'l10n_mode' => 'exclude', 'config' => ['type' => 'datetime', 'format' => 'date', 'dbType' => 'date', 'required' => true]],
        'valid_until' => ['label' => $l . 'valid_until', 'l10n_mode' => 'exclude', 'config' => ['type' => 'datetime', 'format' => 'date', 'dbType' => 'date', 'nullable' => true]],
        'min_consumption' => ['label' => $l . 'min_consumption', 'l10n_mode' => 'exclude', 'config' => ['type' => 'number', 'range' => ['lower' => 0], 'default' => 0]],
        'max_consumption' => ['label' => $l . 'max_consumption', 'l10n_mode' => 'exclude', 'config' => ['type' => 'number', 'range' => ['lower' => 0], 'default' => 0]],
        'green' => ['label' => $l . 'green', 'l10n_mode' => 'exclude', 'config' => ['type' => 'check', 'renderType' => 'checkboxToggle', 'default' => 0]],
        'contract_months' => ['label' => $l . 'contract_months', 'l10n_mode' => 'exclude', 'config' => ['type' => 'number', 'range' => ['lower' => 0, 'upper' => 24], 'default' => 12]],
    ],
    'palettes' => [
        'price' => ['label' => 'fs_service.messages:palette.price', 'showitem' => 'base_price, unit_price, --linebreak--, valid_from, valid_until'],
        'range' => ['label' => 'fs_service.messages:palette.range', 'showitem' => 'min_consumption, max_consumption'],
        'language' => ['showitem' => 'sys_language_uid, l10n_parent'],
    ],
    'types' => ['0' => ['showitem' => '
        --div--;core.form.tabs:general, name, commodity, description, features, green, contract_months, --palette--;;price, --palette--;;range,
        --div--;core.form.tabs:language, --palette--;;language,
        --div--;core.form.tabs:access, hidden,
    ']],
];
