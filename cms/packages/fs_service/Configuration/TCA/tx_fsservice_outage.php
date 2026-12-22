<?php

declare(strict_types=1);

$l = 'fs_service.messages:outage.';
$commodities = array_map(
    static fn(string $key): array => ['label' => 'fs_service.messages:commodity.' . $key, 'value' => $key],
    ['power', 'gas', 'water', 'heat', 'fiber', 'light']
);

return [
    'ctrl' => [
        'title' => 'fs_service.messages:outage',
        'label' => 'title',
        'label_alt' => 'state,starts_at',
        'label_alt_force' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'default_sortby' => 'starts_at DESC',
        // An outage must be public within seconds. It is never part of a workspace, but stays editable while one is selected.
        'versioningWS' => false,
        'versioningWS_alwaysAllowLiveEdit' => true,
        'languageField' => 'sys_language_uid',
        'transOrigPointerField' => 'l10n_parent',
        'transOrigDiffSourceField' => 'l10n_diffsource',
        'translationSource' => 'l10n_source',
        'enablecolumns' => ['disabled' => 'hidden'],
        'typeicon_classes' => ['default' => 'actions-exclamation-triangle'],
        'groupName' => 'falkensund',
    ],
    'columns' => [
        'title' => ['label' => $l . 'title', 'l10n_mode' => 'prefixLangTitle', 'config' => ['type' => 'input', 'max' => 160, 'required' => true, 'eval' => 'trim']],
        'commodity' => ['label' => 'fs_service.messages:commodity', 'l10n_mode' => 'exclude', 'config' => ['type' => 'select', 'renderType' => 'selectSingle', 'items' => $commodities, 'default' => 'power']],
        'kind' => ['label' => $l . 'kind', 'l10n_mode' => 'exclude', 'config' => ['type' => 'select', 'renderType' => 'selectSingle', 'default' => 'incident', 'items' => [
            ['label' => $l . 'kind.incident', 'value' => 'incident'],
            ['label' => $l . 'kind.planned', 'value' => 'planned'],
        ]]],
        'state' => ['label' => $l . 'state', 'l10n_mode' => 'exclude', 'config' => ['type' => 'select', 'renderType' => 'selectSingle', 'default' => 'reported', 'items' => [
            ['label' => $l . 'state.reported', 'value' => 'reported'],
            ['label' => $l . 'state.working', 'value' => 'working'],
            ['label' => $l . 'state.resolved', 'value' => 'resolved'],
        ]]],
        'description' => ['label' => $l . 'description', 'config' => ['type' => 'text', 'rows' => 4, 'max' => 1000]],
        'districts' => ['label' => $l . 'districts', 'l10n_mode' => 'exclude', 'config' => ['type' => 'text', 'rows' => 3]],
        'streets' => ['label' => $l . 'streets', 'l10n_mode' => 'exclude', 'config' => ['type' => 'input', 'max' => 255]],
        'starts_at' => ['label' => $l . 'starts_at', 'l10n_mode' => 'exclude', 'config' => ['type' => 'datetime', 'required' => true]],
        'expected_end' => ['label' => $l . 'expected_end', 'l10n_mode' => 'exclude', 'config' => ['type' => 'datetime', 'default' => 0]],
        'resolved_at' => ['label' => $l . 'resolved_at', 'l10n_mode' => 'exclude', 'config' => ['type' => 'datetime', 'default' => 0, 'readOnly' => true]],
        'external_id' => ['label' => $l . 'external_id', 'l10n_mode' => 'exclude', 'config' => ['type' => 'input', 'max' => 64, 'readOnly' => true]],
        'updates' => ['label' => $l . 'updates', 'config' => [
            'type' => 'inline', 'foreign_table' => 'tx_fsservice_outage_update', 'foreign_field' => 'outage', 'foreign_default_sortby' => 'happened_at DESC',
            'appearance' => ['collapseAll' => true, 'useSortable' => false],
        ]],
    ],
    'palettes' => [
        'state' => ['showitem' => 'commodity, kind, state'],
        'time' => ['label' => 'fs_service.messages:palette.time', 'showitem' => 'starts_at, expected_end, --linebreak--, resolved_at, external_id'],
        'language' => ['showitem' => 'sys_language_uid, l10n_parent'],
    ],
    'types' => ['0' => ['showitem' => '
        --div--;core.form.tabs:general, title, --palette--;;state, description, districts, streets, --palette--;;time, updates,
        --div--;core.form.tabs:language, --palette--;;language,
        --div--;core.form.tabs:access, hidden,
    ']],
];
