<?php

declare(strict_types=1);

namespace Falkensund\FsCore\DataProcessing;

use Falkensund\FsCore\Serializer\FileSerializer;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;
use TYPO3\CMS\Frontend\Resource\FileCollector;

/**
 * Alias "fs-files": files of one relation field in the shape of FileSerializer.
 */
final readonly class FilesJsonProcessor implements DataProcessorInterface
{
    public function __construct(private FileSerializer $files) {}

    /**
     * @param array<string, mixed> $contentObjectConfiguration
     * @param array<string, mixed> $processorConfiguration
     * @param array<string, mixed> $processedData
     * @return array<string, mixed>
     */
    public function process(ContentObjectRenderer $cObj, array $contentObjectConfiguration, array $processorConfiguration, array $processedData): array
    {
        $collector = GeneralUtility::makeInstance(FileCollector::class);
        $collector->addFilesFromRelation(
            $cObj->getCurrentTable(),
            (string)$cObj->stdWrapValue('fieldName', $processorConfiguration, 'media'),
            $cObj->data
        );
        $processedData[(string)$cObj->stdWrapValue('as', $processorConfiguration, 'files')]
            = array_values(array_filter(array_map($this->files->serialize(...), $collector->getFiles())));
        return $processedData;
    }
}
