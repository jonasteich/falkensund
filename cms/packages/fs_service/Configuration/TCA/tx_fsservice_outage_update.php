<?php

declare(strict_types=1);

$l = 'fs_service.messages:outage_update.';

return [
    'ctrl' => [
        'title' => 'fs_service.messages:outage_update',
        'label' => 'message',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'default_sortby' => 'happened_at DESC',
        'hideTable' => true,
        'versioningWS' => false,
        'versioningWS_alwaysAllowLiveEdit' => true,
        'languageField' => 'sys_language_uid',
        'transOrigPointerField' => 'l10n_parent',
        'transOrigDiffSourceField' => 'l10n_diffsource',
        'translationSource' => 'l10n_source',
        'typeicon_classes' => ['default' => 'actions-comment'],
    ],
    'columns' => [
        'outage' => ['config' => ['type' => 'passthrough']],
        'happened_at' => ['label' => $l . 'happened_at', 'config' => ['type' => 'datetime', 'required' => true]],
        'message' => ['label' => $l . 'message', 'config' => ['type' => 'text', 'rows' => 2, 'max' => 500, 'required' => true]],
    ],
    'types' => ['0' => ['showitem' => 'happened_at, message']],
];
