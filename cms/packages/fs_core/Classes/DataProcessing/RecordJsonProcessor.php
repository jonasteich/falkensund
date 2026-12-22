<?php

declare(strict_types=1);

namespace Falkensund\FsCore\DataProcessing;

use Falkensund\FsCore\Serializer\RecordSerializer;
use TYPO3\CMS\Core\Domain\RecordFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;

/**
 * Alias "fs-record": serializes the current record (or only a comma separated list of columns).
 *
 *     dataProcessing.10 = fs-record
 *     dataProcessing.10.as = content
 *     dataProcessing.10.columns = fs_*, categories
 */
final readonly class RecordJsonProcessor implements DataProcessorInterface
{
    public function __construct(
        private RecordFactory $recordFactory,
        private RecordSerializer $serializer,
    ) {}

    /**
     * @param array<string, mixed> $contentObjectConfiguration
     * @param array<string, mixed> $processorConfiguration
     * @param array<string, mixed> $processedData
     * @return array<string, mixed>
     */
    public function process(ContentObjectRenderer $cObj, array $contentObjectConfiguration, array $processorConfiguration, array $processedData): array
    {
        $record = $this->recordFactory->createResolvedRecordFromDatabaseRow($cObj->getCurrentTable(), $cObj->data);
        $columns = GeneralUtility::trimExplode(',', (string)$cObj->stdWrapValue('columns', $processorConfiguration, ''), true);
        $processedData[(string)$cObj->stdWrapValue('as', $processorConfiguration, 'content')] = $this->serializer->fields($record, $cObj, 0, $columns);
        return $processedData;
    }
}
