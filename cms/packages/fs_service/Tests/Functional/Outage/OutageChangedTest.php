<?php

declare(strict_types=1);

namespace Falkensund\FsService\Tests\Functional\Outage;

use Falkensund\FsCore\Tests\Functional\ExtensionTestCase;
use Falkensund\FsService\Outage\OutageChanged;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Webhooks\WebhookTypesRegistry;

final class OutageChangedTest extends ExtensionTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/base.csv');
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($this->setUpBackendUser(1));
    }

    /**
     * Webhook messages have to be services. If the class is excluded in Services.yaml, nothing is ever sent, without any error.
     */
    #[Test]
    public function messageIsKnownAsWebhook(): void
    {
        self::assertTrue($this->get(WebhookTypesRegistry::class)->hasWebhookType('falkensund/outage-changed'));
    }

    #[Test]
    public function receiversLearnAboutEveryPublicChange(): void
    {
        $uid = $this->create();
        self::assertSame(['open'], $this->announcedStates());
        $this->edit([$uid => ['hidden' => 1]]);
        $this->edit([], [$uid => ['delete' => 1]]);
        self::assertSame(['open', 'withdrawn', 'withdrawn'], $this->announcedStates());
    }

    #[Test]
    public function failedDeletionIsNotAnnounced(): void
    {
        $uid = $this->create();
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($this->setUpBackendUser(2));
        $dataHandler = $this->edit([], [$uid => ['delete' => 1]]);
        self::assertNotSame([], $dataHandler->errorLog);
        self::assertSame(['open'], $this->announcedStates());
    }

    private function create(): int
    {
        return (int)$this->edit(['NEW1' => ['pid' => 1, 'title' => 'Hafenstraße', 'commodity' => 'power', 'kind' => 'fault', 'state' => 'open', 'starts_at' => time()]])->substNEWwithIDs['NEW1'];
    }

    /**
     * @param array<int|string, array<string, mixed>> $data
     * @param array<int, array<string, mixed>> $commands
     */
    private function edit(array $data, array $commands = []): DataHandler
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($data === [] ? [] : ['tx_fsservice_outage' => $data], $commands === [] ? [] : ['tx_fsservice_outage' => $commands]);
        $dataHandler->process_datamap();
        $dataHandler->process_cmdmap();
        return $dataHandler;
    }

    /**
     * @return list<string>
     */
    private function announcedStates(): array
    {
        return array_map(static fn(string $body): string => preg_match('/OutageChanged[^:]*state";s:\d+:"(\w+)"/', $body, $match) === 1 ? $match[1] : $body, $this->queuedMessages(OutageChanged::class));
    }
}
