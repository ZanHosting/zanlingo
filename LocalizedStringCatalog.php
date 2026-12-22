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
 * Every map of texts in the folders it is given, each declared by its
 * enum (LocalizedStringMap::declaredBy()): every text enum in their
 * `_enum` folders, at any depth, found as TableCatalog finds tables, so
 * no second list can miss one. Built once, when the worker starts: a
 * text's map is found by its enum, and a translation tool's audit compares
 * every map's names with the rows held. Two maps of one name with one
 * owner stop it.
 */
final readonly class LocalizedStringCatalog
{
    /** The folder a text enum is in, at any depth of one of the folders. */
    private const string ENUM_FOLDER = '/_enum/';

    /** @var array<string, array<string, LocalizedStringMap>> By owner, then map name, each in order. */
    public array $maps;

    /**
     * @var array<string, array<string, int>> By owner, then map name: the
     *     number of the map's first case. Every case the catalog declares
     *     has a number, from 0, in the order of `$maps` and then of each
     *     map's `caseNames`; a case's number is its map's first number
     *     plus its position there. A reader that keeps something for each
     *     case, such as a translation tool's count of what each language lacks,
     *     keeps integers by it in place of names.
     */
    public array $firstCaseNumbers;

    /** How many cases the catalog declares: one more than the last case's number. */
    public int $caseCount;

    /** @var array<class-string<LocalizedString>, LocalizedStringMap> By the enum naming the map's texts. */
    private array $mapsByNames;

    /**
     * @param list<LocalizedStringFolder> $folders Where the text enums
     *     are: each folder's `_enum` folders, but those in a folder that
     *     is another of them, which is read for itself.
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

    /** The map `$text` is a name of. */
    public function mapOf(LocalizedString $text): LocalizedStringMap
    {
        return $this->mapsByNames[$text::class];
    }

    /** The map `$name` of the owner `$owner`, or null when no code declares one. */
    public function map(string $owner, string $name): ?LocalizedStringMap
    {
        return $this->maps[$owner][$name] ?? null;
    }

    /**
     * Every text enum in `$folder`'s `_enum` folders, at any depth, in
     * one walk that leaves out a folder that is another of `$folders`.
     *
     * @param list<LocalizedStringFolder> $folders
     *
     * @return list<class-string<LocalizedString>>
     */
    private static function enumsIn(
        LocalizedStringFolder $folder,
        array $folders,
    ): array {
        $others = [];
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
