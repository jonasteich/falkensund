<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Serializer;

/**
 * Maps database column names to the camelCase keys of the public JSON contract.
 */
final class FieldName
{
    public const VENDOR_PREFIX = 'fs_';

    public static function toJsonKey(string $column): string
    {
        if (str_starts_with($column, self::VENDOR_PREFIX)) {
            $column = substr($column, strlen(self::VENDOR_PREFIX));
        }
        return lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $column))));
    }
}
