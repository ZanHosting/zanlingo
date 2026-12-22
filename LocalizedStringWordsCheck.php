<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo;

use ZanHosting\ZanLingo\_dto\LocalizedStringFolder;
use ZanHosting\ZanLingo\_enum\Language;
use ZanHosting\ZanLingo\_enum\LocalizedStringPart;
use ZanHosting\ZanLingo\_enum\PluralCategory;
use ZanHosting\ZanLingo\_interface\PlaceholderName;
use ZanHosting\ZanLingo\definition\LocalizedStringMap;
use function array_map;
use function basename;
use function glob;
use function in_array;
use function is_dir;
use function is_string;
use function preg_match_all;

/**
 * What is wrong with a package's words files, by the checks a translation tool
 * makes on a save: a file names a language, an owner whose maps are in its
 * folder, maps and names those maps declare, parts their names have,
 * plural forms, and only the brackets a text takes. The export writes the
 * files right; this finds one someone changed by hand. An application's
 * boot check runs it on every package's folder before a landing.
 */
final readonly class LocalizedStringWordsCheck
{
    public function __construct(private LocalizedStringCatalog $catalog) {}

    /**
     * Each problem with `$folder`'s words files, as a sentence; none for a
     * folder with no words, or with files that pass.
     *
     * @return list<string>
     */
    public function problems(LocalizedStringFolder $folder): array
    {
        if ($folder->words === null || !is_dir(filename: $folder->words)) {
            return [];
        }
        $problems = [];
        $paths = glob(pattern: "{$folder->words}/*.php") ?: [];
        foreach ($paths as $path) {
            $tag = basename(path: $path, suffix: '.php');
            if (Language::forTag(tag: $tag) === null) {
                $problems[] = "{$path} names no language ZanLingo knows.";
                continue;
            }
            /** @var array<string, array<string, array<int, array<int, array<string, string>>>>> $words What the export writes. */
            $words = require $path;
            foreach ($words as $owner => $maps) {
                foreach ($maps as $mapName => $parts) {
                    $map = $this->catalog->map(owner: $owner, name: $mapName);
                    if (
                        $map === null
                        || !$folder->holds(map: $map)
                    ) {
                        $problems[] = "{$path}: {$owner} · {$mapName} is no map of this folder.";
                        continue;
                    }
                    foreach ($parts as $partValue => $forms) {
                        foreach ($forms as $formValue => $names) {
                            foreach ($names as $name => $text) {
                                $problems = [
                                    ...$problems,
                                    ...self::textProblems(
                                        where: "{$path}: {$owner} · {$mapName} · {$name}",
                                        map: $map,
                                        name: $name,
                                        partValue: $partValue,
                                        formValue: $formValue,
                                        text: $text,
                                    ),
                                ];
                            }
                        }
                    }
                }
            }
        }
        return $problems;
    }

    /**
     * What is wrong with one text's words in a file: its name, its part,
     * its form, or a bracket its map doesn't let it take.
     *
     * @return list<string>
     */
    private static function textProblems(
        string $where,
        LocalizedStringMap $map,
        string $name,
        int $partValue,
        int $formValue,
        mixed $text,
    ): array {
        if (!isset($map->caseNames[$name])) {
            return ["{$where} is no name of the map."];
        }
        $problems = [];
        $part = LocalizedStringPart::tryFrom(value: $partValue);
        if (
            $part === null
            || !in_array(
                needle: $part,
                haystack: $map->partsOf(caseName: $name),
                strict: true,
            )
        ) {
            $problems[] = "{$where} has no part {$partValue}.";
        }
        if (PluralCategory::tryFrom(value: $formValue) === null) {
            $problems[] = "{$where} has no form {$formValue}.";
        }
        if (!is_string(value: $text)) {
            $problems[] = "{$where} holds no words.";
            return $problems;
        }
        $spec = $map->spec(caseName: $name);
        $taken = array_map(
            callback: static fn(PlaceholderName $placeholder): int|string => $placeholder->value,
            array: $spec->placeholders,
        );
        if ($spec->counted) {
            $taken[] = 'count';
        }
        preg_match_all(
            pattern: '/\{([a-z_]+)}/',
            subject: $text,
            matches: $brackets,
        );
        foreach ($brackets[1] as $bracket) {
            if (!in_array(needle: $bracket, haystack: $taken, strict: true)) {
                $problems[] = "{$where} has a bracket it doesn't take, {{$bracket}}.";
            }
        }
        return $problems;
    }
}
