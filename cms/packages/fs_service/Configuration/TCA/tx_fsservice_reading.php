<?php

declare(strict_types=1);

$l = 'fs_service.messages:reading.';

return [
    'ctrl' => [
        'title' => 'fs_service.messages:reading',
        'label' => 'read_on',
        'label_alt' => 'value,source',
        'label_alt_force' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'default_sortby' => 'read_on DESC',
        'typeicon_classes' => ['default' => 'content-number'],
        'groupName' => 'falkensund',
    ],
    'columns' => [
        'meter' => ['label' => $l . 'meter', 'config' => ['type' => 'group', 'allowed' => 'tx_fsservice_meter', 'relationship' => 'manyToOne', 'size' => 1, 'default' => 0]],
        'value' => ['label' => $l . 'value', 'config' => ['type' => 'number', 'range' => ['lower' => 0], 'default' => 0]],
        'read_on' => ['label' => $l . 'read_on', 'config' => ['type' => 'datetime', 'format' => 'date', 'dbType' => 'date', 'required' => true]],
        'source' => ['label' => $l . 'source', 'config' => ['type' => 'select', 'renderType' => 'selectSingle', 'default' => 'company', 'items' => array_map(
            static fn(string $source): array => ['label' => $l . 'source.' . $source, 'value' => $source],
            ['customer', 'company', 'estimate']
        )]],
        'needs_review' => ['label' => $l . 'needs_review', 'config' => ['type' => 'check', 'renderType' => 'checkboxToggle', 'default' => 0]],
    ],
    'types' => ['0' => ['showitem' => 'meter, value, read_on, source, needs_review']],
];
