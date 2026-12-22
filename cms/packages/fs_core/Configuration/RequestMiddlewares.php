<?php

declare(strict_types=1);

use Falkensund\FsCore\Api\ApiDispatcher;

return [
    'frontend' => [
        'falkensund/fs-core/api' => [
            'target' => ApiDispatcher::class,
            'after' => [
                'typo3/cms-frontend/site',
                'typo3/cms-frontend/authentication',
                'headless/mode-setter',
            ],
            'before' => [
                'typo3/cms-frontend/page-resolver',
                'typo3/cms-frontend/static-route-resolver',
            ],
        ],
    ],
];
