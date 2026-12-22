<?php

declare(strict_types=1);

defined('TYPO3') or die();

// Set by PublicationDateHook. Two editable dates with the same meaning would contradict each other.
$GLOBALS['TCA']['pages']['types'][1766391001]['columnsOverrides']['starttime']['config']['readOnly'] = true;
