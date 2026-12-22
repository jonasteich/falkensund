<?php

declare(strict_types=1);

$l = 'fs_service.messages:meter.';
$commodities = array_map(
    static fn(string $key): array => ['label' => 'fs_service.messages:commodity.' . $key, 'value' => $key],
    ['power', 'gas', 'heat', 'water']
);

return [
    'ctrl' => [
        'title' => 'fs_service.messages:meter',
        'label' => 'number',
        'label_alt' => 'commodity,address',
        'label_alt_force' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'default_sortby' => 'number',
        'enablecolumns' => ['disabled' => 'hidden'],
        'typeicon_classes' => ['default' => 'actions-dashboard'],
        'groupName' => 'falkensund',
    ],
    'columns' => [
        'number' => ['label' => $l . 'number', 'config' => ['type' => 'input', 'max' => 40, 'required' => true, 'eval' => 'trim,unique']],
        'commodity' => ['label' => 'fs_service.messages:commodity', 'config' => ['type' => 'select', 'renderType' => 'selectSingle', 'items' => $commodities, 'default' => 'power']],
        'owner' => ['label' => $l . 'owner', 'config' => ['type' => 'group', 'allowed' => 'fe_users', 'relationship' => 'manyToOne', 'size' => 1, 'default' => 0]],
        'address' => ['label' => $l . 'address', 'config' => ['type' => 'input', 'max' => 160]],
    ],
    'types' => ['0' => ['showitem' => 'number, commodity, owner, address, hidden']],
];
