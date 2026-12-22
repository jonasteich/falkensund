<?php

declare(strict_types=1);

namespace Falkensund\FsMagazine\Hook;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\MathUtility;

/**
 * An article appears when its publication date is reached. The date is written to "starttime", because that is
 * what the core respects everywhere: page access, menus, links, sitemap, search index and cache lifetime.
 */
final readonly class PublicationDateHook
{
    private const DOKTYPE_ARTICLE = 1766391001;

    /**
     * @param array<string, mixed> $fieldArray
     */
    public function processDatamap_postProcessFieldArray(string $status, string $table, string|int $id, array &$fieldArray, DataHandler $dataHandler): void
    {
        if ($table !== 'pages' || !array_key_exists('fs_published_at', $fieldArray)) {
            return;
        }
        $doktype = $fieldArray['doktype']
            ?? (MathUtility::canBeInterpretedAsInteger($id) ? BackendUtility::getRecord('pages', (int)$id, 'doktype')['doktype'] ?? 0 : 0);
        if ((int)$doktype === self::DOKTYPE_ARTICLE) {
            $fieldArray['starttime'] = (int)$fieldArray['fs_published_at'];
        }
    }
}
