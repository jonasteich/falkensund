<?php

declare(strict_types=1);

namespace Falkensund\FsService\Outage;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Symfony\Component\Messenger\MessageBusInterface;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\DataHandling\DataHandler;

/**
 * Keeps "resolved_at" in line with the state and informs webhooks, no matter which way a record was changed:
 * form, outage centre, reaction or import.
 */
#[Autoconfigure(public: true)]
final class OutageDataHandlerHook
{
    /** Receivers have to take down a notice that is hidden or deleted. */
    private const string WITHDRAWN = 'withdrawn';
    /** @var array<int, true> */
    private array $changed = [];

    /** @var array<int, array<string, mixed>|null> */
    private array $deleted = [];

    public function __construct(
        private readonly MessageBusInterface $bus,
    ) {}

    /**
     * @param array<string, mixed> $fieldArray
     */
    public function processDatamap_postProcessFieldArray(string $status, string $table, string|int $id, array &$fieldArray, DataHandler $dataHandler): void
    {
        if ($table !== OutageRepository::TABLE || !isset($fieldArray['state'])) {
            return;
        }
        $fieldArray['resolved_at'] = $fieldArray['state'] === 'resolved' ? time() : 0;
    }

    /**
     * @param array<string, mixed> $fieldArray
     */
    public function processDatamap_afterDatabaseOperations(string $status, string $table, string|int $id, array $fieldArray, DataHandler $dataHandler): void
    {
        if ($table !== OutageRepository::TABLE || $fieldArray === []) {
            return;
        }
        $uid = (int)($dataHandler->substNEWwithIDs[$id] ?? $id);
        if ($uid > 0) {
            $this->changed[$uid] = true;
        }
    }

    /**
     * The record is still readable at this point, afterwards only its uid would be left.
     */
    public function processCmdmap_preProcess(string $command, string $table, string|int $id): void
    {
        if ($command !== 'delete' || $table !== OutageRepository::TABLE) {
            return;
        }
        $this->deleted[(int)$id] = BackendUtility::getRecord(OutageRepository::TABLE, (int)$id);
    }

    public function processCmdmap_postProcess(string $command, string $table, string|int $id): void
    {
        $outage = $this->deleted[(int)$id] ?? null;
        unset($this->deleted[(int)$id]);
        // Without permission the record is still there.
        if ($outage === null || (int)$outage['sys_language_uid'] > 0 || BackendUtility::getRecord(OutageRepository::TABLE, (int)$id) !== null) {
            return;
        }
        $this->bus->dispatch(new OutageChanged(
            (int)$id,
            (string)$outage['title'],
            (string)$outage['commodity'],
            self::WITHDRAWN,
            (int)$outage['starts_at'],
            (int)$outage['expected_end'],
        ));
    }

    public function processDatamap_afterAllOperations(DataHandler $dataHandler): void
    {
        $changed = array_keys($this->changed);
        $this->changed = [];
        foreach ($changed as $uid) {
            $outage = BackendUtility::getRecord(OutageRepository::TABLE, $uid);
            if ($outage === null || (int)$outage['sys_language_uid'] > 0) {
                continue;
            }
            $this->bus->dispatch(new OutageChanged(
                $uid,
                (string)$outage['title'],
                (string)$outage['commodity'],
                (bool)$outage['hidden'] ? self::WITHDRAWN : (string)$outage['state'],
                (int)$outage['starts_at'],
                (int)$outage['expected_end'],
            ));
        }
    }
}
