<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo;

use ZanHosting\ZanLingo\_dto\LocalizedStringFolder;
use ZanHosting\ZanLingo\_enum\Language;
use ZanHosting\ZanLingo\_interface\LocalizedStringStore;
use function is_file;

/**
 * The words a package ships, for a package used on its own: one file per
 * language in its folder's `words`, `<tag>.php` (`en.php`, `zh-Hans.php`),
 * each returning `[owner => [map => [part => [form => [name => words]]]]]`
 * with the parts' and the forms' values as keys. The export writes them
 * from the rows an application holds; nobody edits them by
 * hand. A file is required once per worker, and OPcache holds its array
 * once per node, so every worker shares it. A language with no file has
 * no words, and ZanLingo shows its texts in English (`en.php`), as it
 * does a text a file lacks.
 */
final class FileLocalizedStringStore implements LocalizedStringStore
{
    /**
     * @var array<int, list<array<string, array<string, array<int, array<int, array<string, string>>>>>>>
     *     By language: each folder's words file read, in the folders' order.
     */
    private array $files = [];

    /** @param list<LocalizedStringFolder> $folders The packages' folders, ZanLingo::mapFolder() among them. */
    public function __construct(private readonly array $folders) {}

    public function mapWords(
        Language $language,
        string $owner,
        string $map,
    ): array {
        $files =
            $this->files[$language->value] ??=
                $this->read(
                    language: $language,
                );
        foreach ($files as $words) {
            if (isset($words[$owner][$map])) {
                return $words[$owner][$map];
            }
        }
        return [];
    }

    /**
     * Every folder's words file in `$language` that exists.
     *
     * @return list<array<string, array<string, array<int, array<int, array<string, string>>>>>>
     */
    private function read(Language $language): array
    {
        $files = [];
        foreach ($this->folders as $folder) {
            $path = self::wordsFile(folder: $folder, language: $language);
            if ($path !== null && is_file(filename: $path)) {
                /** @var array<string, array<string, array<int, array<int, array<string, string>>>>> $words What the export writes. */
                $words = require $path;
                $files[] = $words;
            }
        }
        return $files;
    }

    /** The file `$folder`'s package keeps its words in `$language` in; null for a folder with no words. */
    public static function wordsFile(
        LocalizedStringFolder $folder,
        Language $language,
    ): ?string {
        return $folder->words === null
            ? null
            : "{$folder->words}/{$language->tag()}.php";
    }
}
