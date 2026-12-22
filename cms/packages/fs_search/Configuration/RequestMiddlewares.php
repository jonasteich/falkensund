<?php

declare(strict_types=1);

use Falkensund\FsSearch\Indexing\IndexableMarkupMiddleware;

return [
    'frontend' => [
        // Inside the Solr indexing middleware: it must see the converted response.
        'falkensund/fs-search/indexable-markup' => [
            'target' => IndexableMarkupMiddleware::class,
            'after' => ['apache-solr-for-typo3/indexing'],
            'before' => ['typo3/cms-frontend/content-length-headers'],
        ],
    ],
];
