<?php

declare(strict_types=1);

namespace Falkensund\FsMagazine\Domain;

use Falkensund\FsCore\Serializer\RecordSerializer;
use TYPO3\CMS\Core\Domain\RecordFactory;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

final readonly class ArticleTeaserFactory
{
    public function __construct(
        private RecordFactory $recordFactory,
        private RecordSerializer $serializer,
    ) {}

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public function fromRows(array $rows, ContentObjectRenderer $cObj): array
    {
        return array_values(array_filter(array_map(
            fn(array $row): ?array => $this->serializer->serialize(
                $this->recordFactory->createResolvedRecordFromDatabaseRow('pages', $row),
                $cObj,
                1
            ),
            $rows
        )));
    }
}
