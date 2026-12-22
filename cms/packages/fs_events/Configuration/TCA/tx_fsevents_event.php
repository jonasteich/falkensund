<?php

declare(strict_types=1);

$l = 'fs_events.messages:event.';

return [
    'ctrl' => [
        'title' => 'fs_events.messages:event',
        'label' => 'title',
        'label_alt' => 'starts_at',
        'label_alt_force' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'default_sortby' => 'starts_at DESC',
        'versioningWS' => true,
        'origUid' => 't3_origuid',
        'languageField' => 'sys_language_uid',
        'transOrigPointerField' => 'l10n_parent',
        'transOrigDiffSourceField' => 'l10n_diffsource',
        'translationSource' => 'l10n_source',
        'enablecolumns' => ['disabled' => 'hidden', 'starttime' => 'starttime', 'endtime' => 'endtime', 'fe_group' => 'fe_group'],
        'typeicon_classes' => ['default' => 'content-calendar'],
        'groupName' => 'falkensund',
    ],
    'columns' => [
        'title' => ['label' => $l . 'title', 'l10n_mode' => 'prefixLangTitle', 'config' => ['type' => 'input', 'size' => 50, 'max' => 180, 'required' => true, 'eval' => 'trim']],
        'slug' => [
            'label' => $l . 'slug',
            'config' => ['type' => 'slug', 'generatorOptions' => ['fields' => ['title'], 'replacements' => ['/' => '-']], 'fallbackCharacter' => '-', 'eval' => 'uniqueInSite', 'default' => ''],
        ],
        'state' => [
            'label' => $l . 'state',
            'l10n_mode' => 'exclude',
            'config' => [
                'type' => 'select', 'renderType' => 'selectSingle', 'default' => 'scheduled',
                'items' => [
                    ['label' => $l . 'state.scheduled', 'value' => 'scheduled'],
                    ['label' => $l . 'state.cancelled', 'value' => 'cancelled'],
                ],
            ],
        ],
        'teaser' => ['label' => $l . 'teaser', 'config' => ['type' => 'text', 'rows' => 3, 'max' => 300]],
        'description' => ['label' => $l . 'description', 'config' => ['type' => 'text', 'enableRichtext' => true]],
        'image' => ['label' => $l . 'image', 'config' => ['type' => 'file', 'allowed' => 'common-image-types', 'maxitems' => 1]],
        'starts_at' => ['label' => $l . 'starts_at', 'l10n_mode' => 'exclude', 'config' => ['type' => 'datetime', 'required' => true]],
        'ends_at' => ['label' => $l . 'ends_at', 'l10n_mode' => 'exclude', 'config' => ['type' => 'datetime', 'required' => true]],
        'location' => [
            'label' => $l . 'location',
            'l10n_mode' => 'exclude',
            'config' => ['type' => 'group', 'allowed' => 'tx_fssitepackage_location', 'relationship' => 'manyToOne', 'size' => 1, 'default' => 0],
        ],
        'price' => ['label' => $l . 'price', 'config' => ['type' => 'input', 'size' => 30, 'max' => 80]],
        'registration_enabled' => ['label' => $l . 'registration_enabled', 'l10n_mode' => 'exclude', 'onChange' => 'reload', 'config' => ['type' => 'check', 'renderType' => 'checkboxToggle', 'default' => 0]],
        'capacity' => [
            'label' => $l . 'capacity', 'description' => $l . 'capacity.description', 'l10n_mode' => 'exclude', 'displayCond' => 'FIELD:registration_enabled:REQ:true',
            'config' => ['type' => 'number', 'range' => ['lower' => 0, 'upper' => 5000], 'default' => 0],
        ],
        'max_seats' => [
            'label' => $l . 'max_seats', 'l10n_mode' => 'exclude', 'displayCond' => 'FIELD:registration_enabled:REQ:true',
            'config' => ['type' => 'number', 'range' => ['lower' => 1, 'upper' => 20], 'default' => 4],
        ],
        'waitlist' => ['label' => $l . 'waitlist', 'l10n_mode' => 'exclude', 'displayCond' => 'FIELD:registration_enabled:REQ:true', 'config' => ['type' => 'check', 'renderType' => 'checkboxToggle', 'default' => 1]],
        'registration_deadline' => [
            'label' => $l . 'registration_deadline', 'description' => $l . 'registration_deadline.description', 'l10n_mode' => 'exclude', 'displayCond' => 'FIELD:registration_enabled:REQ:true',
            'config' => ['type' => 'datetime', 'default' => 0],
        ],
        'categories' => ['config' => ['type' => 'category'], 'l10n_mode' => 'exclude'],
    ],
    'palettes' => [
        'time' => ['label' => 'fs_events.messages:palette.time', 'showitem' => 'starts_at, ends_at, --linebreak--, location, price'],
        'registration' => ['label' => 'fs_events.messages:palette.registration', 'showitem' => 'registration_enabled, waitlist, --linebreak--, capacity, max_seats, registration_deadline'],
        'language' => ['showitem' => 'sys_language_uid, l10n_parent'],
        'access' => ['showitem' => 'starttime, endtime, --linebreak--, fe_group'],
    ],
    'types' => [
        '0' => ['showitem' => '
            --div--;core.form.tabs:general, title, slug, state, --palette--;;time, teaser, description, image,
            --div--;fs_events.messages:tab.registration, --palette--;;registration,
            --div--;core.form.tabs:categories, categories,
            --div--;core.form.tabs:language, --palette--;;language,
            --div--;core.form.tabs:access, hidden, --palette--;;access,
        '],
    ],
];
