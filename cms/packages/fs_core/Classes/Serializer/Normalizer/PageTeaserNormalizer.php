<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Serializer\Normalizer;

use Falkensund\FsCore\Serializer\LinkSerializer;
use Falkensund\FsCore\Serializer\RecordNormalizerInterface;
use Falkensund\FsCore\Serializer\RecordSerializer;
use TYPO3\CMS\Core\Domain\RecordInterface;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

/**
 * Related pages are delivered as teasers, never as full records.
 */
final readonly class PageTeaserNormalizer implements RecordNormalizerInterface
{
    public function __construct(private LinkSerializer $links) {}

    public function supports(RecordInterface $record): bool
    {
        return $record->getMainType() === 'pages';
    }

    public function normalize(RecordInterface $record, ContentObjectRenderer $cObj, RecordSerializer $serializer, int $depth): ?array
    {
        $link = $this->links->serialize('t3://page?uid=' . $record->getUid(), $cObj);
        if ($link === null) {
            return null;
        }
        $fields = $serializer->fields($record, $cObj, $depth, ['title', 'subtitle', 'abstract', 'media', 'categories', 'fs_article_type', 'fs_published_at']);
        $fields['image'] = $fields['media'][0] ?? null;
        unset($fields['media']);
        return ['id' => $record->getUid(), 'link' => $link] + $fields;
    }
}
