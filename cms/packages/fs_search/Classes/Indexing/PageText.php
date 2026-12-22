<?php

declare(strict_types=1);

namespace Falkensund\FsSearch\Indexing;

/**
 * Turns the JSON of a page into minimal markup for the indexer: headings keep their weight, everything
 * else becomes a paragraph. The page title is a field of its own. Works with an allow list, so ids, tokens and form state never get into the index.
 */
final readonly class PageText
{
    /** Elements which only repeat other pages or have no text of their own. */
    private const SKIPPED_TYPES = [
        'felogin_login', 'form_formframework', 'fs_article_teaser', 'fs_outage_ticker', 'fs_search',
        'fsevents_calendar', 'fsevents_manage', 'fsevents_teaser', 'fsmagazine_list', 'fsservice_portal',
        'menu_subpages',
    ];
    private const HEADINGS = ['header', 'title', 'question'];
    private const TEXTS = [
        'subheader', 'subtitle', 'abstract', 'eyebrow', 'intro', 'text', 'bodytext', 'description', 'answer', 'quote',
        'badge', 'name', 'role', 'street', 'city', 'note', 'caption', 'tableCaption', 'cell',
    ];

    /**
     * @param array<string, mixed> $page
     */
    public function toMarkup(array $page): string
    {
        $parts = [];
        foreach (['subtitle', 'abstract'] as $key) {
            if (is_string($page[$key] ?? null) && $page[$key] !== '') {
                $parts[] = $this->paragraph($page[$key]);
            }
        }
        $this->collect($page['content'] ?? [], $parts);
        return implode("\n", $parts);
    }

    /**
     * @param list<string> $parts
     */
    private function collect(mixed $value, array &$parts): void
    {
        if (!is_array($value)) {
            return;
        }
        if (isset($value['content'], $value['type']) && in_array($value['type'], self::SKIPPED_TYPES, true)) {
            return;
        }
        foreach ($value as $key => $child) {
            if (is_array($child)) {
                $this->collect($child, $parts);
            } elseif (is_string($child) && trim($child) !== '') {
                if (in_array($key, self::HEADINGS, true)) {
                    $parts[] = '<h2>' . htmlspecialchars(strip_tags($child)) . '</h2>';
                } elseif (in_array($key, self::TEXTS, true)) {
                    $parts[] = $this->paragraph($child);
                }
            }
        }
    }

    private function paragraph(string $text): string
    {
        // A space per tag keeps "<li>one</li><li>two</li>" from becoming "onetwo".
        $plain = html_entity_decode(strip_tags(str_replace('<', ' <', $text)), ENT_QUOTES | ENT_HTML5);
        return '<p>' . htmlspecialchars(trim((string)preg_replace('/\s+/u', ' ', $plain))) . '</p>';
    }
}
