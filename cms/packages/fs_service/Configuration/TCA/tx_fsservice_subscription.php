<?php

declare(strict_types=1);

$l = 'fs_service.messages:subscription.';

return [
    'ctrl' => [
        'title' => 'fs_service.messages:subscription',
        'label' => 'email',
        'label_alt' => 'status',
        'label_alt_force' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'default_sortby' => 'uid DESC',
        'rootLevel' => 1,
        'adminOnly' => true,
        'readOnly' => true,
        'typeicon_classes' => ['default' => 'actions-envelope'],
        'groupName' => 'falkensund',
    ],
    'columns' => [
        'email' => ['label' => $l . 'email', 'config' => ['type' => 'email', 'readOnly' => true]],
        'status' => ['label' => $l . 'status', 'config' => ['type' => 'select', 'renderType' => 'selectSingle', 'readOnly' => true, 'default' => 'pending', 'items' => array_map(
            static fn(string $status): array => ['label' => $l . 'status.' . $status, 'value' => $status],
            ['pending', 'active', 'unsubscribed']
        )]],
        'topics' => ['label' => $l . 'topics', 'config' => ['type' => 'input', 'readOnly' => true]],
        'site' => ['label' => $l . 'site', 'config' => ['type' => 'input', 'max' => 60, 'readOnly' => true]],
        'language' => ['label' => $l . 'language', 'config' => ['type' => 'number', 'readOnly' => true, 'default' => 0]],
        'expires_at' => ['label' => $l . 'expires_at', 'config' => ['type' => 'datetime', 'readOnly' => true, 'default' => 0]],
        'confirmed_at' => ['label' => $l . 'confirmed_at', 'config' => ['type' => 'datetime', 'readOnly' => true, 'default' => 0]],
        'nonce' => ['label' => $l . 'nonce', 'config' => ['type' => 'passthrough']],
    ],
    'types' => ['0' => ['showitem' => 'email, status, topics, site, language, expires_at, confirmed_at']],
];
