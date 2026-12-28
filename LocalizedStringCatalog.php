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
use ZanHosting\ZanLingo\definition\LocalizedStringEnumDefinition;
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
 * Discovers the definition of every localized string enum in the given folders
 * (`LocalizedStringEnumDefinition::declaredBy()`). Scans every `_enum` directory at any
 * depth (just like TableCatalog discovers tables) so no separate registry can
 * drift out of sync. Built once at worker startup; two definitions with the same site or package name and enum name
 * throw immediately.
 */
final readonly class LocalizedStringCatalog
{
    /** Subdirectory containing text enums, matched at any depth. */
    private const string ENUM_FOLDER = '/_enum/';

    /** @var array<string, array<string, LocalizedStringEnumDefinition>> Enum definitions indexed by site or package name, then enum name, sorted alphabetically. */
    public array $enumDefinitions;

    /** @var array<class-string<LocalizedString>, LocalizedStringEnumDefinition> Enum definitions indexed by their enum class name. */
    private array $definitionsByEnumClass;

    /**
     * @param list<LocalizedStringFolder> $folders Folders whose `_enum` subdirectories
     *     are scanned. Subfolders listed as separate entries are skipped here and
     *     scanned on their own.
     */
    public function __construct(array $folders)
    {
        $definitions = [];
        $definitionsByEnumClass = [];
        foreach ($folders as $folder) {
            foreach (self::enumsIn(folder: $folder, folders: $folders) as $enumClass) {
                $enumDefinition = LocalizedStringEnumDefinition::declaredBy(enumClass: $enumClass);
                $other = $definitions[$enumDefinition->siteOrPackageName][$enumDefinition->enumName] ?? null;
                if ($other !== null) {
                    throw new LogicException(
                        message: "Two enum definitions are named '{$enumDefinition->enumName}' with the site or package name {$enumDefinition->siteOrPackageName}: {$enumClass} and {$other->enumClass}.",
                    );
                }
                $definitions[$enumDefinition->siteOrPackageName][$enumDefinition->enumName] = $enumDefinition;
                $definitionsByEnumClass[$enumClass] = $enumDefinition;
            }
        }
        ksort(array: $definitions);
        foreach ($definitions as &$definitionsOfOne) {
            ksort(array: $definitionsOfOne);
        }
        unset($definitionsOfOne);
        $this->enumDefinitions = $definitions;
        $this->definitionsByEnumClass = $definitionsByEnumClass;
    }

    /** Returns the enum definition that holds `$text`. */
    public function enumDefinitionOf(LocalizedString $text): LocalizedStringEnumDefinition
    {
        return $this->definitionsByEnumClass[$text::class];
    }

    /** Returns the enum definition `$enumName` for `$siteOrPackageName`, or null if none is declared. */
    public function enumDefinition(string $siteOrPackageName, string $enumName): ?LocalizedStringEnumDefinition
    {
        return $this->enumDefinitions[$siteOrPackageName][$enumName] ?? null;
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
        $others = $folder->skippedFolders;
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
