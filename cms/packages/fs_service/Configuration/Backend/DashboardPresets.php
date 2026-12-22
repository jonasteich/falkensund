<?php

declare(strict_types=1);

return [
    // User TSconfig "options.dashboard.dashboardPresetsForNewUsers" makes this the first page after the login.
    'fsOutages' => [
        'title' => 'fs_service.messages:widget.outages.title',
        'description' => 'fs_service.messages:widget.outages.description',
        'iconIdentifier' => 'fs-service-module',
        'defaultWidgets' => ['fsOutages'],
        'showInWizard' => true,
    ],
];
