<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Serializer;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use TYPO3\CMS\Core\Domain\RecordInterface;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

/**
 * Extension point: maps records of one table to a purpose-built JSON shape
 * (e.g. pages => teaser) instead of the generic field-by-field output.
 */
#[AutoconfigureTag('fs_core.record_normalizer')]
interface RecordNormalizerInterface
{
    public function supports(RecordInterface $record): bool;

    /**
     * @return array<string, mixed>|null null drops the record from the output
     */
    public function normalize(RecordInterface $record, ContentObjectRenderer $cObj, RecordSerializer $serializer, int $depth): ?array;
}
