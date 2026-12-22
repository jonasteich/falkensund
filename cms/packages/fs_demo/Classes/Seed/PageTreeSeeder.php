<?php

declare(strict_types=1);

namespace Falkensund\FsDemo\Seed;

final readonly class PageTreeSeeder
{
    private const TYPES = ['article' => 1766391001, 'campaign' => 1766391002];
    private const PAGE_KEYS = ['id' => 1, 'content' => 1, 'children' => 1, 'type' => 1, 'root' => 1, 'layout' => 1, 'hidden_in_menu' => 1, 'no_translation' => 1];

    public function __construct(private RecordWriter $writer) {}

    /**
     * @param list<array<string, mixed>> $pages
     */
    public function seed(array $pages, int $parent, string $folder): void
    {
        $position = $parent;
        foreach ($pages as $page) {
            $id = (int)$page['id'];
            $record = [
                'doktype' => self::TYPES[$page['type'] ?? ''] ?? 1,
                'hidden' => 0,
                'nav_hide' => (int)($page['hidden_in_menu'] ?? 0),
                'is_siteroot' => (int)($page['root'] ?? 0),
                ...array_diff_key($page, self::PAGE_KEYS),
            ];
            if (isset($page['layout'])) {
                $record['backend_layout'] = 'pagets__' . $page['layout'];
            } elseif (isset($page['type'])) {
                $record['backend_layout'] = 'pagets__' . $page['type'];
            }
            $this->writer->create('pages', $record, $position, $folder, $id);
            $position = -$id;
            $this->content($page['content'] ?? [], $id, $folder);
            $this->seed($page['children'] ?? [], $id, $folder);
        }
    }

    /**
     * @param list<array<string, mixed>> $elements
     * @param array<string, int> $container
     */
    private function content(array $elements, int $page, string $folder, array $container = []): void
    {
        // A positive pid means "top of the page": children of a container start behind it instead.
        $position = isset($container['tx_container_parent']) ? -$container['tx_container_parent'] : $page;
        foreach ($elements as $element) {
            $children = $element['children'] ?? [];
            $record = [
                'CType' => $element['type'],
                'colPos' => $container['colPos'] ?? $element['col'] ?? 0,
                ...array_diff_key($element, ['type' => 1, 'col' => 1, 'children' => 1, 'flex' => 1, 'form' => 1]),
                ...$container,
            ];
            if (isset($element['flex'])) {
                $record['pi_flexform'] = $this->flexForm('sDEF', $element['flex']);
            }
            if (isset($element['form'])) {
                $record['pi_flexform'] = $this->flexForm('sDEF', ['settings.persistenceIdentifier' => $element['form'], 'settings.overrideFinishers' => 0]);
            }
            $uid = $this->writer->create('tt_content', $record, $position, $folder);
            $position = -$uid;
            foreach ($children as $column => $items) {
                $this->content($items, $page, $folder, ['colPos' => (int)$column, 'tx_container_parent' => $uid]);
            }
        }
    }

    /**
     * @param array<string, int|string> $values
     * @return array<string, mixed>
     */
    private function flexForm(string $sheet, array $values): array
    {
        return ['data' => [$sheet => ['lDEF' => array_map(static fn(int|string $value): array => ['vDEF' => $value], $values)]]];
    }
}
