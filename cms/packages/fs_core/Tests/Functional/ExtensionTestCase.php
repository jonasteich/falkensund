<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Tests\Functional;

use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * All extensions of the project in an own database. They depend on each other, so partial sets are not worth the time.
 */
abstract class ExtensionTestCase extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['install', 'rte_ckeditor', 'filemetadata', 'lowlevel', 'reports', 'form', 'felogin', 'seo', 'webhooks', 'reactions', 'dashboard', 'workspaces', 'redirects', 'fluid_styled_content', 'scheduler'];

    protected array $testExtensionsToLoad = [
        'b13/container',
        'friendsoftypo3/headless',
        'friendsoftypo3/content-blocks',
        'falkensund/fs-core',
        'falkensund/fs-sitepackage',
        'falkensund/fs-events',
        'falkensund/fs-service',
    ];

    /** Messages wait in the queue, as in the real configuration. */
    protected array $configurationToUseInTestInstance = ['SYS' => ['messenger' => ['routing' => ['*' => 'doctrine']]]];

    /**
     * @return list<string>
     */
    protected function queuedMessages(string $class): array
    {
        $bodies = $this->getConnectionPool()->getConnectionForTable('sys_messenger_messages')
            ->select(['body'], 'sys_messenger_messages', [], [], ['id' => 'ASC'])->fetchFirstColumn();
        return array_values(array_filter(array_map(stripslashes(...), $bodies), static fn(string $body): bool => str_contains($body, $class . '"')));
    }
}
