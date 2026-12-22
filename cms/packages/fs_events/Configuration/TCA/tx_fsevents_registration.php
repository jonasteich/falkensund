<?php

declare(strict_types=1);

$l = 'fs_events.messages:registration.';
$readOnly = static fn(string $field, array $config): array => ['label' => $l . $field, 'config' => $config + ['readOnly' => true]];

// Personal data: never translated, never versioned, never edited through generic record forms.
return [
    'ctrl' => [
        'title' => 'fs_events.messages:registration',
        'label' => 'last_name',
        'label_alt' => 'first_name,status',
        'label_alt_force' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'default_sortby' => 'uid DESC',
        'readOnly' => true,
        'typeicon_classes' => ['default' => 'content-user'],
        'groupName' => 'falkensund',
    ],
    'columns' => [
        'event' => $readOnly('event', ['type' => 'group', 'allowed' => 'tx_fsevents_event', 'relationship' => 'manyToOne', 'default' => 0]),
        'status' => $readOnly('status', [
            'type' => 'select', 'renderType' => 'selectSingle', 'default' => 'pending',
            'items' => array_map(
                static fn(string $status): array => ['label' => $l . 'status.' . $status, 'value' => $status],
                ['pending', 'confirmed', 'waitlisted', 'cancelled', 'expired']
            ),
        ]),
        'seats' => $readOnly('seats', ['type' => 'number', 'default' => 1]),
        'first_name' => $readOnly('first_name', ['type' => 'input', 'max' => 80]),
        'last_name' => $readOnly('last_name', ['type' => 'input', 'max' => 80]),
        'email' => $readOnly('email', ['type' => 'email']),
        'note' => $readOnly('note', ['type' => 'text']),
        'site' => $readOnly('site', ['type' => 'input', 'max' => 60]),
        'language' => $readOnly('language', ['type' => 'number', 'default' => 0]),
        'expires_at' => $readOnly('expires_at', ['type' => 'datetime', 'default' => 0]),
        'waiting_since' => $readOnly('waiting_since', ['type' => 'datetime', 'default' => 0]),
        'reminded_at' => $readOnly('reminded_at', ['type' => 'datetime', 'default' => 0]),
        'notified_cancellation' => $readOnly('notified_cancellation', ['type' => 'check', 'default' => 0]),
    ],
    'types' => ['0' => ['showitem' => 'event, status, seats, first_name, last_name, email, note, site, language, expires_at, waiting_since, reminded_at, notified_cancellation']],
];
