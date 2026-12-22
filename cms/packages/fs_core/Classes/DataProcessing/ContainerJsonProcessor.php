<?php

declare(strict_types=1);

namespace Falkensund\FsCore\DataProcessing;

use B13\Container\Domain\Factory\FrontendContainerFactory;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;

/**
 * Alias "fs-container": renders the children of an EXT:container element grouped by column.
 * Children stay JSON strings here; EXT:headless decodes them when it encodes the parent.
 */
final readonly class ContainerJsonProcessor implements DataProcessorInterface
{
    public function __construct(
        private FrontendContainerFactory $containerFactory,
        private Context $context,
    ) {}

    /**
     * @param array<string, mixed> $contentObjectConfiguration
     * @param array<string, mixed> $processorConfiguration
     * @param array<string, mixed> $processedData
     * @return array<string, mixed>
     */
    public function process(ContentObjectRenderer $cObj, array $contentObjectConfiguration, array $processorConfiguration, array $processedData): array
    {
        $columns = [];
        $container = $this->containerFactory->buildContainer($cObj, $this->context);
        // Ordered by first child, not by column
        $columnPositions = $container->getChildrenColPos();
        sort($columnPositions);
        foreach ($columnPositions as $colPos) {
            $elements = [];
            foreach ($container->getChildrenByColPos($colPos) as $child) {
                $json = $cObj->cObjGetSingle('RECORDS', ['tables' => 'tt_content', 'source' => $child['uid']]);
                if ($json !== '') {
                    $elements[] = $json;
                }
            }
            $columns[] = ['colPos' => $colPos, 'elements' => $elements];
        }
        $processedData[(string)$cObj->stdWrapValue('as', $processorConfiguration, 'columns')] = $columns;
        return $processedData;
    }
}
