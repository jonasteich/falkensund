<?php

declare(strict_types=1);

namespace Falkensund\FsDemo\Seed;

use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final readonly class Fixtures
{
    public const DIRECTORY = 'EXT:fs_demo/Resources/Private/Fixtures/';

    /**
     * @return array<int|string, mixed>
     */
    public function load(string $file): array
    {
        $data = Yaml::parseFile($this->path($file));
        return $this->resolveDates(is_array($data) ? $data : []);
    }

    /**
     * Generated per computer by "ddev setup", never part of the repository.
     */
    public function secret(string $name): string
    {
        $value = (string)getenv($name);
        if ($value === '') {
            throw new \RuntimeException($name . ' is not set. Run "ddev setup" first.', 1766391610);
        }
        return $value;
    }

    public function path(string $file): string
    {
        return GeneralUtility::getFileAbsFileName(self::DIRECTORY . $file);
    }

    /**
     * "@+14 days 18:00" keeps the demo states (past, running, planned) true on every day it is seeded.
     *
     * @param array<int|string, mixed> $data
     * @return array<int|string, mixed>
     */
    private function resolveDates(array $data): array
    {
        array_walk_recursive($data, static function (mixed &$value): void {
            if (is_string($value) && str_starts_with($value, '@')) {
                $value = new \DateTimeImmutable(substr($value, 1))->format('Y-m-d\TH:i:s');
            }
        });
        return $data;
    }
}
