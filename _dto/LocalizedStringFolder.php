<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

use ZanHosting\ZanLingo\definition\LocalizedStringMap;
use function str_starts_with;

/**
 * A folder whose `_enum` folders, at any depth, hold text enums, and the
 * namespace its classes are in, as an autoloader finds them there: where
 * a LocalizedStringCatalog looks for maps. A package's folder names
 * where its words are too, one `<tag>.php` file per language
 * (FileLocalizedStringStore); an application that keeps its words in a
 * store of its own names none.
 */
final readonly class LocalizedStringFolder
{
    public function __construct(
        public string $folder,
        public string $namespace,
        public ?string $words = null,
    ) {}

    /** Whether `$map` is one of this folder's maps, by its enum's namespace. */
    public function holds(LocalizedStringMap $map): bool
    {
        return str_starts_with(
            haystack: $map->names,
            needle: "{$this->namespace}\\",
        );
    }
}
