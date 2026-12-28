<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

use ZanHosting\ZanLingo\definition\LocalizedStringEnumDefinition;
use function str_starts_with;

/**
 * Describes a directory whose `_enum` subdirectories (at any depth) contain
 * text enums, along with the PHP namespace mapping to that root. Standalone
 * packages also provide a `words` directory with one `<tag>.php` file per
 * language (`FileLocalizedStringStore`); applications using another store omit
 * it. Nested directories belonging to another namespace are listed in `$skipped`.
 */
final readonly class LocalizedStringFolder
{
    public function __construct(
        public string $folder,
        public string $namespace,
        public ?string $wordsFolder = null,
        /** @var list<string> Subdirectories skipped when scanning this folder, formatted like `$folder`. */
        public array $skippedFolders = [],
    ) {}

    /** Returns true if `$enumDefinition`'s enum belongs to this folder's namespace. */
    public function holds(LocalizedStringEnumDefinition $enumDefinition): bool
    {
        return str_starts_with(
            haystack: $enumDefinition->enumClass,
            needle: "{$this->namespace}\\",
        );
    }
}
