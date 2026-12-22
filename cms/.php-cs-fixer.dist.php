<?php

declare(strict_types=1);

$config = \TYPO3\CodingStandards\CsFixerConfig::create();
$config->setCacheFile(__DIR__ . '/var/cs-fixer.cache');
$config->getFinder()->in(__DIR__ . '/packages');
return $config;
