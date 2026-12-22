<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Serializer;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use TYPO3\CMS\Core\Collection\LazyRecordCollection;
use TYPO3\CMS\Core\Country\Country;
use TYPO3\CMS\Core\Domain\FlexFormFieldValues;
use TYPO3\CMS\Core\Domain\RecordInterface;
use TYPO3\CMS\Core\LinkHandling\TypolinkParameter;
use TYPO3\CMS\Core\Resource\Collection\LazyFileReferenceCollection;
use TYPO3\CMS\Core\Resource\FileInterface;
use TYPO3\CMS\Core\Schema\Field\CheckboxFieldType;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;
use TYPO3\CMS\Core\Schema\Field\TextFieldType;
use TYPO3\CMS\Core\Schema\TcaSchema;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

/**
 * Generic "Record API => JSON" mapping driven by the TCA schema.
 * New Content Blocks fields show up in the API without writing TypoScript for each of them.
 */
final readonly class RecordSerializer
{
    private const MAX_DEPTH = 5;

    /** Editorial/system columns which are either internal or part of the outer content element envelope. */
    private const INTERNAL_COLUMNS = [
        'CType', 'colPos', 'layout', 'frame_class', 'space_before_class', 'space_after_class',
        'sectionIndex', 'linkToTop', 'sys_language_uid', 'l18n_parent', 'l10n_parent', 'l10n_source',
        'l18n_diffsource', 'l10n_diffsource', 'l10n_state', 'hidden', 'starttime', 'endtime', 'fe_group',
        'editlock', 'rowDescription', 'sorting', 'tx_container_parent', 'foreign_table_parent_uid', 'tablenames', 'fieldname',
        'header_position', 'date', 'pages', 'recursive', 'tx_impexp_origuid',
    ];

    /**
     * @param iterable<RecordNormalizerInterface> $normalizers
     */
    public function __construct(
        private TcaSchemaFactory $schemaFactory,
        private FileSerializer $files,
        private LinkSerializer $links,
        #[AutowireIterator('fs_core.record_normalizer')]
        private iterable $normalizers,
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function serialize(RecordInterface $record, ContentObjectRenderer $cObj, int $depth = 0): ?array
    {
        if ($depth > 0) {
            foreach ($this->normalizers as $normalizer) {
                if ($normalizer->supports($record)) {
                    return $normalizer->normalize($record, $cObj, $this, $depth);
                }
            }
        }
        return ($depth > 0 ? ['id' => $record->getUid()] : []) + $this->fields($record, $cObj, $depth);
    }

    /**
     * @param list<string> $columns column names or fnmatch patterns ("fs_*"); empty means all public columns
     * @return array<string, mixed>
     */
    public function fields(RecordInterface $record, ContentObjectRenderer $cObj, int $depth = 0, array $columns = []): array
    {
        $schema = $this->schemaFor($record);
        $data = [];
        foreach ($record->toArray() as $column => $value) {
            if (!is_string($column) || in_array($column, self::INTERNAL_COLUMNS, true) || !$schema->hasField($column)) {
                continue;
            }
            if ($columns !== [] && !array_any($columns, static fn(string $pattern): bool => fnmatch($pattern, $column))) {
                continue;
            }
            $data[FieldName::toJsonKey($column)] = $this->value($value, $schema->getField($column), $cObj, $depth);
        }
        return $data;
    }

    private function value(mixed $value, FieldTypeInterface $field, ContentObjectRenderer $cObj, int $depth): mixed
    {
        return match (true) {
            $value instanceof LazyFileReferenceCollection => array_values(array_filter(array_map(
                $this->files->serialize(...),
                iterator_to_array($value, false)
            ))),
            $value instanceof FileInterface => $this->files->serialize($value),
            $value instanceof LazyRecordCollection => $this->collection($value, $cObj, $depth),
            $value instanceof RecordInterface => $depth >= self::MAX_DEPTH ? null : $this->serialize($value, $cObj, $depth + 1),
            $value instanceof TypolinkParameter => $this->links->serialize($value, $cObj),
            $value instanceof \DateTimeInterface => $value->format(\DateTimeInterface::ATOM),
            $value instanceof Country => ['iso2' => $value->getAlpha2IsoCode(), 'name' => $value->getName()],
            $value instanceof FlexFormFieldValues => $value->toArray(),
            $field instanceof CheckboxFieldType => $this->checkbox($value, $field),
            $field instanceof TextFieldType && $field->isRichText() => $this->richText((string)$value, $cObj),
            is_string($value) => trim($value),
            default => $value,
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function collection(LazyRecordCollection $collection, ContentObjectRenderer $cObj, int $depth): array
    {
        if ($depth >= self::MAX_DEPTH) {
            return [];
        }
        $items = [];
        foreach ($collection as $child) {
            $item = $child instanceof RecordInterface ? $this->serialize($child, $cObj, $depth + 1) : null;
            if ($item !== null) {
                $items[] = $item;
            }
        }
        return $items;
    }

    private function checkbox(mixed $value, CheckboxFieldType $field): bool|int
    {
        return count($field->getConfiguration()['items'] ?? []) <= 1 ? (bool)$value : (int)$value;
    }

    private function richText(string $value, ContentObjectRenderer $cObj): string
    {
        return $value === '' ? '' : $cObj->parseFunc($value, null, '< lib.parseFunc_RTE');
    }

    private function schemaFor(RecordInterface $record): TcaSchema
    {
        $schema = $this->schemaFactory->get($record->getMainType());
        $type = (string)$record->getRecordType();
        return $schema->hasSubSchema($type) ? $schema->getSubSchema($type) : $schema;
    }
}
