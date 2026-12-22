<?php

declare(strict_types=1);

namespace Falkensund\FsDemo\Seed;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\DataHandling\Model\CorrelationId;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Schema\Capability\TcaSchemaCapability;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\StringUtility;
use TYPO3\CMS\Redirects\Service\SlugService;

/**
 * Writes nested fixture records with the DataHandler, so slugs, reference index and hooks behave as in the backend.
 *
 * Reserved keys of a record: files (field => comma separated images), items (inline field => records),
 * and one key per translation (en, ls).
 */
final class RecordWriter
{
    private const LANGUAGES = ['en' => 1, 'ls' => 2];

    /** @var array<string, array<string, array<string, mixed>>> */
    private array $data = [];

    /** @var array<string, int> */
    private array $fileUids = [];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly TcaSchemaFactory $schemaFactory,
        private readonly StorageRepository $storages,
        private readonly Fixtures $fixtures,
    ) {}

    /**
     * @param array<string, mixed> $record
     */
    public function create(string $table, array $record, int $pid, string $folder, ?int $uid = null): int
    {
        $this->data = [];
        $id = $this->collect($table, $record, $pid, $folder);
        $suggested = [];
        if ($uid !== null) {
            $this->data[$table][$id]['uid'] = $uid;
            $suggested[$table . ':' . $uid] = true;
        }
        $handler = $this->run(array_reverse($this->data, true), [], $suggested);
        $created = (int)($handler->substNEWwithIDs[$id] ?? 0);
        if ($created === 0) {
            throw new \RuntimeException($table . ' was not created: ' . json_encode($record, JSON_UNESCAPED_UNICODE), 1766391601);
        }
        $this->translate($table, $created, $record);
        return $created;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $commands
     * @param array<string, true> $suggestedUids
     */
    public function run(array $data, array $commands = [], array $suggestedUids = []): DataHandler
    {
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->suggestedInsertUids = $suggestedUids;
        // Fixture slugs replace generated ones. Without this mark EXT:redirects would create a redirect for each of them.
        $correlationId = CorrelationId::forSubject('fs_demo', SlugService::CORRELATION_ID_IDENTIFIER);
        $handler->start($data, $commands, correlationId: $correlationId);
        $handler->process_datamap();
        $handler->process_cmdmap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException(implode("\n", $handler->errorLog), 1766391602);
        }
        return $handler;
    }

    /**
     * @param array<string, mixed> $record
     */
    private function collect(string $table, array $record, int $pid, string $folder): string
    {
        $id = StringUtility::getUniqueId('NEW');
        $fields = array_diff_key($record, self::LANGUAGES, ['files' => 1, 'items' => 1, 'pid' => 1]);
        // Reserve the position now: the DataHandler needs the parent before its children.
        $this->data[$table][$id] = [];
        $childPid = $pid < 0 ? $this->pidOf($table, -$pid) : $pid;
        foreach ($record['files'] ?? [] as $field => $names) {
            $references = [];
            foreach (GeneralUtility::trimExplode(',', (string)$names, true) as $name) {
                $reference = StringUtility::getUniqueId('NEW');
                $this->data['sys_file_reference'][$reference] = ['uid_local' => $this->file($name, $folder), 'pid' => $childPid];
                $references[] = $reference;
            }
            $fields[$field] = implode(',', $references);
        }
        foreach ($record['items'] ?? [] as $field => $items) {
            $configuration = $this->schemaFactory->get($table)->getField($field)->getConfiguration();
            $children = [];
            foreach ($items as $item) {
                $children[] = $this->collect($configuration['foreign_table'], $item, $childPid, $folder);
            }
            $fields[$field] = implode(',', $children);
        }
        $this->data[$table][$id] = ['pid' => $pid, ...$fields];
        return $id;
    }

    /**
     * @param array<string, mixed> $record
     */
    private function translate(string $table, int $uid, array $record): void
    {
        foreach (self::LANGUAGES as $key => $language) {
            if (!array_key_exists($key, $record)) {
                continue;
            }
            // b13/container has already translated the children of a container together with it.
            $translated = $this->translationOf($table, $uid, $language);
            if ($translated === null) {
                $this->run([], [$table => [$uid => ['localize' => $language]]]);
                $translated = $this->translationOf($table, $uid, $language)
                    ?? throw new \RuntimeException(sprintf('No translation %d of %s:%d', $language, $table, $uid), 1766391603);
            }
            $data = [];
            $this->collectTranslation($table, $uid, $translated, $record, $key, $language, $data);
            $this->run($data);
        }
    }

    /**
     * @param array<string, mixed> $record
     * @param array<string, array<int, mixed>> $data
     */
    private function collectTranslation(string $table, int $uid, int $translated, array $record, string $key, int $language, array &$data): void
    {
        $fields = $record[$key] ?? [];
        if ($this->schemaFactory->get($table)->hasCapability(TcaSchemaCapability::RestrictionDisabledField)) {
            $disabled = $this->schemaFactory->get($table)->getCapability(TcaSchemaCapability::RestrictionDisabledField)->getFieldName();
            $fields[$disabled] = 0;
        }
        // "[Translate to English:]" prefixes must not survive on fields without a translation in the fixture.
        foreach ($this->schemaFactory->get($table)->getFields() as $field) {
            $name = $field->getName();
            if (($field->getConfiguration()['l10n_mode'] ?? '') === 'prefixLangTitle' || isset($record[$name])) {
                if (is_string($record[$name] ?? null) && !isset($fields[$name]) && in_array($field->getType(), ['input', 'text'], true)) {
                    $fields[$name] = $record[$name];
                }
            }
        }
        $data[$table][$translated] = $fields;
        foreach ($record['items'] ?? [] as $field => $items) {
            $configuration = $this->schemaFactory->get($table)->getField($field)->getConfiguration();
            foreach ($this->childrenOf($configuration, $uid) as $index => $childUid) {
                $childTranslation = $this->translationOf($configuration['foreign_table'], $childUid, $language);
                if ($childTranslation !== null) {
                    $this->collectTranslation($configuration['foreign_table'], $childUid, $childTranslation, $items[$index], $key, $language, $data);
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $configuration
     * @return list<int>
     */
    private function childrenOf(array $configuration, int $uid): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable($configuration['foreign_table']);
        return array_map(intval(...), $query
            ->select('uid')
            ->from($configuration['foreign_table'])
            ->where($query->expr()->eq($configuration['foreign_field'], $query->createNamedParameter($uid, Connection::PARAM_INT)))
            ->orderBy($configuration['foreign_sortby'] ?? 'uid')
            ->addOrderBy('uid')
            ->executeQuery()
            ->fetchFirstColumn());
    }

    public function translationOf(string $table, int $uid, int $language): ?int
    {
        $schema = $this->schemaFactory->get($table);
        if (!$schema->isLanguageAware()) {
            return null;
        }
        $capability = $schema->getCapability(TcaSchemaCapability::Language);
        $query = $this->connectionPool->getQueryBuilderForTable($table);
        $query->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));
        $found = $query
            ->select('uid')
            ->from($table)
            ->where(
                $query->expr()->eq($capability->getTranslationOriginPointerField()->getName(), $query->createNamedParameter($uid, Connection::PARAM_INT)),
                $query->expr()->eq($capability->getLanguageField()->getName(), $query->createNamedParameter($language, Connection::PARAM_INT)),
            )
            ->executeQuery()
            ->fetchOne();
        return $found === false ? null : (int)$found;
    }

    private function pidOf(string $table, int $uid): int
    {
        return (int)$this->connectionPool->getConnectionForTable($table)->select(['pid'], $table, ['uid' => $uid])->fetchOne();
    }

    public function file(string $name, string $folder): int
    {
        return $this->fileUids[$folder . '/' . $name] ??= $this->import($name, $folder);
    }

    private function import(string $name, string $folder): int
    {
        $storage = $this->storages->getDefaultStorage() ?? throw new \RuntimeException('No default storage', 1766391604);
        $target = $storage->hasFolder($folder) ? $storage->getFolder($folder) : $storage->createFolder($folder);
        $temporary = GeneralUtility::tempnam('fs_demo_');
        copy($this->fixtures->path('Images/' . $name), $temporary);
        $file = $storage->addFile($temporary, $target, $name, DuplicationBehavior::REPLACE);
        $alternatives = $this->fixtures->load('images.yaml');
        $metaUid = (int)$file->getMetaData()->offsetGet('uid');
        if ($metaUid > 0 && isset($alternatives[$name])) {
            $this->run(['sys_file_metadata' => [$metaUid => ['alternative' => $alternatives[$name]['de']]]]);
            if ($this->translationOf('sys_file_metadata', $metaUid, 1) === null) {
                $this->run([], ['sys_file_metadata' => [$metaUid => ['localize' => 1]]]);
            }
            $translated = $this->translationOf('sys_file_metadata', $metaUid, 1);
            if ($translated !== null) {
                $this->run(['sys_file_metadata' => [$translated => ['alternative' => $alternatives[$name]['en']]]]);
            }
        }
        return (int)$file->getUid();
    }
}
