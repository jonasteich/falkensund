<?php

declare(strict_types=1);

use Falkensund\FsMagazine\Controller\ArticleController;
use Falkensund\FsMagazine\Hook\PublicationDateHook;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin('FsMagazine', 'List', [ArticleController::class => 'list']);

$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass']['fs_magazine'] = PublicationDateHook::class;
