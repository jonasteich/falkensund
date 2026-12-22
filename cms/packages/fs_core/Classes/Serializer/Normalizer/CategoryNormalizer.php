<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Serializer\Normalizer;

use Falkensund\FsCore\Serializer\RecordNormalizerInterface;
use Falkensund\FsCore\Serializer\RecordSerializer;
use TYPO3\CMS\Core\Domain\RecordInterface;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

final readonly class CategoryNormalizer implements RecordNormalizerInterface
{
    public function supports(RecordInterface $record): bool
    {
        return $record->getMainType() === 'sys_category';
    }

    public function normalize(RecordInterface $record, ContentObjectRenderer $cObj, RecordSerializer $serializer, int $depth): array
    {
        return ['id' => $record->getUid(), 'title' => (string)$record->get('title')];
    }
}
