<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo;

use FilesystemIterator;
use LogicException;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use ZanHosting\ZanLingo\_dto\LocalizedStringFolder;
use ZanHosting\ZanLingo\_interface\LocalizedString;
use ZanHosting\ZanLingo\definition\LocalizedStringMap;
use function count;
use function enum_exists;
use function in_array;
use function is_subclass_of;
use function ksort;
use function str_contains;
use function str_ends_with;
use function str_replace;
use function strlen;
use function substr;

/**
 * Discovers every localized string map declared by enums in the given folders
 * (`LocalizedStringMap::declaredBy()`). Scans every `_enum` directory at any
 * depth (just like TableCatalog discovers tables) so no separate registry can
 * drift out of sync. Built once at worker startup; duplicate owner/map names
 * throw immediately.
 */
final readonly class LocalizedStringCatalog
{
    /** Subdirectory containing text enums, matched at any depth. */
    private const string ENUM_FOLDER = '/_enum/';

    /** @var array<string, array<string, LocalizedStringMap>> Maps indexed by owner, then map name, sorted alphabetically. */
    public array $maps;

    /**
     * @var array<string, array<string, int>> Starting case index for each map,
     *     keyed by owner and map name. Every case in the catalog receives a
     *     sequential integer starting at 0 in `$maps` and `caseNames` order,
     *     allowing callers (such as translation audits) to track per-case data
     *     in compact integer-indexed arrays.
     */
    public array $firstCaseNumbers;

    /** Total number of localized string cases declared in the catalog. */
    public int $caseCount;

    /** @var array<class-string<LocalizedString>, LocalizedStringMap> Maps indexed by their enum class name. */
    private array $mapsByNames;

    /**
     * @param list<LocalizedStringFolder> $folders Folders whose `_enum` subdirectories
     *     are scanned. Subfolders listed as separate entries are skipped here and
     *     scanned on their own.
     */
    public function __construct(array $folders)
    {
        $maps = [];
        $mapsByNames = [];
        foreach ($folders as $folder) {
            foreach (self::enumsIn(folder: $folder, folders: $folders) as $names) {
                $map = LocalizedStringMap::declaredBy(names: $names);
                $other = $maps[$map->owner][$map->name] ?? null;
                if ($other !== null) {
                    throw new LogicException(
                        message: "Two maps are named '{$map->name}' with the owner {$map->owner}: {$names} and {$other->names}.",
                    );
                }
                $maps[$map->owner][$map->name] = $map;
                $mapsByNames[$names] = $map;
            }
        }
        ksort(array: $maps);
        foreach ($maps as &$ownersMaps) {
            ksort(array: $ownersMaps);
        }
        unset($ownersMaps);
        $firstCaseNumbers = [];
        $caseCount = 0;
        foreach ($maps as $owner => $ownersMaps) {
            foreach ($ownersMaps as $name => $map) {
                $firstCaseNumbers[$owner][$name] = $caseCount;
                $caseCount += count(value: $map->caseNames);
            }
        }
        $this->firstCaseNumbers = $firstCaseNumbers;
        $this->caseCount = $caseCount;
        $this->maps = $maps;
        $this->mapsByNames = $mapsByNames;
    }

    /** Returns the map that owns `$text`. */
    public function mapOf(LocalizedString $text): LocalizedStringMap
    {
        return $this->mapsByNames[$text::class];
    }

    /** Returns the map `$name` for `$owner`, or null if none is declared. */
    public function map(string $owner, string $name): ?LocalizedStringMap
    {
        return $this->maps[$owner][$name] ?? null;
    }

    /**
     * Finds every text enum under `$folder`'s `_enum` subdirectories at any depth,
     * skipping subfolders that belong to other entries in `$folders`.
     *
     * @param list<LocalizedStringFolder> $folders
     *
     * @return list<class-string<LocalizedString>>
     */
    private static function enumsIn(
        LocalizedStringFolder $folder,
        array $folders,
    ): array {
        $others = $folder->skipped;
        foreach ($folders as $other) {
            if ($other->folder !== $folder->folder) {
                $others[] = $other->folder;
            }
        }
        $files = new RecursiveIteratorIterator(
            iterator: new RecursiveCallbackFilterIterator(
                iterator: new RecursiveDirectoryIterator(
                    directory: $folder->folder,
                    flags: FilesystemIterator::SKIP_DOTS,
                ),
                callback: static fn(SplFileInfo $file): bool => !$file->isDir()
                || !in_array(
                    needle: $file->getPathname(),
                    haystack: $others,
                    strict: true,
                ),
            ),
        );
        $enums = [];
        foreach ($files as $file) {
            /** @var SplFileInfo $file */
            $path = $file->getPathname();
            $isEnumFile =
                str_ends_with(haystack: $path, needle: '.php')
                && str_contains(haystack: $path, needle: self::ENUM_FOLDER);
            if (!$isEnumFile) {
                continue;
            }
            $class =
                $folder->namespace
                . '\\'
                . str_replace(
                    search: '/',
                    replace: '\\',
                    subject: substr(
                        string: $path,
                        offset: strlen(string: $folder->folder) + 1,
                        length: -4,
                    ),
                );
            if (
                enum_exists(enum: $class)
                && is_subclass_of(
                    object_or_class: $class,
                    class: LocalizedString::class,
                )
            ) {
                $enums[] = $class;
            }
        }
        return $enums;
    }
}
