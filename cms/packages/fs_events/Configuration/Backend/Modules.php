<?php

declare(strict_types=1);

use Falkensund\FsEvents\Controller\Backend\RegistrationModuleController;

return [
    'fs_events_registrations' => [
        'parent' => 'content',
        'position' => ['after' => 'records'],
        'access' => 'user',
        'workspaces' => 'live',
        'path' => '/module/content/fs-events',
        'iconIdentifier' => 'fs-events-module',
        'labels' => 'fs_events.module',
        'routes' => [
            '_default' => ['target' => RegistrationModuleController::class . '::overviewAction'],
            'event' => ['target' => RegistrationModuleController::class . '::eventAction', 'methods' => ['GET']],
            'export' => ['target' => RegistrationModuleController::class . '::exportAction', 'methods' => ['GET']],
            'cancel' => ['target' => RegistrationModuleController::class . '::cancelAction', 'methods' => ['POST']],
        ],
    ],
];
