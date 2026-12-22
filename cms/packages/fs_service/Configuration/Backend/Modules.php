<?php

declare(strict_types=1);

use Falkensund\FsService\Controller\Backend\OutageModuleController;

return [
    'fs_service_outages' => [
        'parent' => 'content',
        'position' => ['after' => 'fs_events_registrations'],
        'access' => 'fs-outage-editor',
        'path' => '/module/content/fs-outages',
        'iconIdentifier' => 'fs-service-module',
        'labels' => 'fs_service.module',
        'routes' => [
            '_default' => ['target' => OutageModuleController::class . '::overviewAction'],
            'update' => ['target' => OutageModuleController::class . '::updateAction', 'methods' => ['POST']],
        ],
    ],
];
