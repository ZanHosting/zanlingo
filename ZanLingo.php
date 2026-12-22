<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo;

use DateTimeImmutable;
use ZanHosting\ZanLingo\_dto\LocalizedSentences;
use ZanHosting\ZanLingo\_dto\LocalizedStringFolder;
use ZanHosting\ZanLingo\_dto\LocalizedText;
use ZanHosting\ZanLingo\_dto\PlaceholderValue;
use ZanHosting\ZanLingo\_dto\ReadableBytes;
use ZanHosting\ZanLingo\_dto\ReadableDate;
use ZanHosting\ZanLingo\_dto\ReadableDuration;
use ZanHosting\ZanLingo\_dto\ReadableMoney;
use ZanHosting\ZanLingo\_dto\ReadableTime;
use ZanHosting\ZanLingo\_dto\Verbatim;
use ZanHosting\ZanLingo\_enum\DateTimePlaceholder;
use ZanHosting\ZanLingo\_enum\Language;
use ZanHosting\ZanLingo\_enum\LocalizedStringPart;
use ZanHosting\ZanLingo\_enum\PluralCategory;
use ZanHosting\ZanLingo\_enum\QuantityPlaceholder;
use ZanHosting\ZanLingo\_interface\LocalizedString;
use ZanHosting\ZanLingo\_interface\LocalizedStringPackage;
use ZanHosting\ZanLingo\_interface\LocalizedStringStore;
use ZanHosting\ZanLingo\definition\LocalizedStringMap;
use ZanHosting\ZanLingo\maps\_enum\BytesLocalizedString;
use ZanHosting\ZanLingo\maps\_enum\DateLocalizedString;
use ZanHosting\ZanLingo\maps\_enum\DurationsLocalizedString;
use ZanHosting\ZanLingo\maps\_enum\MoneyLocalizedString;
use ZanHosting\ZanUtils\_dto\PointInTime;
use function abs;
use function array_map;
use function count;
use function gmdate;
use function implode;
use function intdiv;
use function is_int;
use function max;
use function preg_replace;
use function round;
use function str_contains;
use function strtolower;
use function strtr;
use function time;

/**
 * Every text a person reads, in the reader's language: its words come
 * from a store (LocalizedStringStore), a map at a time, and ZanLingo does
 * the rest. A text's words come back with their brackets filled: a count
 * and whole numbers written the reader's way, its plural form picked by
 * the reader's language, or its OTHER form where that one has no words. A
 * text with no words in the reader's language comes back in English,
 * its brackets still filled the reader's way (numbers, dates, money),
 * so a text not yet translated reads as English rather than a code; a
 * text with no English either comes back as its case's name, so a text
 * never written is plain on the page and nothing breaks. The English is
 * for the reader only: what counts a text as missing reads the rows.
 * Dates, times,
 * durations, money and sizes are ZanLingo's own texts (Date, Durations,
 * Money, Bytes), owned by
 * `zanhosting.zanlingo`.
 */
final class ZanLingo implements LocalizedStringPackage
{
    /** The bracket a text's count goes in; the count also picks the text's plural form. */
    public const string COUNT_PLACEHOLDER = '{count}';

    /**
     * The key scriptWords() adds to a counted text it hands wholly in
     * English, holding English's tag: core.js localizedText() then picks
     * the text's plural form by English's rules.
     */
    public const string SCRIPT_PLURAL_LANGUAGE = 'plural_language';

    /**
     * @param LocalizedStringCatalog $catalog The maps of every text ZanLingo
     *     is asked for, built once.
     * @param LocalizedStringStore $store Where their words are.
     */
    public function __construct(
        public readonly LocalizedStringCatalog $catalog,
        private readonly LocalizedStringStore $store,
    ) {}

    /** The owner of ZanLingo's own texts (LocalizedStringMap::packageOwner()). */
    public static function owner(): string
    {
        return LocalizedStringMap::packageOwner(
            vendor: 'zanhosting',
            package: 'zanlingo',
        );
    }

    /** Where ZanLingo's own text enums and words are, for a catalog and a file store. */
    public static function mapFolder(): LocalizedStringFolder
    {
        return new LocalizedStringFolder(
            folder: __DIR__,
            namespace: __NAMESPACE__,
            words: __DIR__
                . '/words',
        );
    }

    /**
     * A text in `$language`, its brackets filled: `$part` of it, for a
     * name that has more than one, or else what the name is called, its
     * map's first part (a plain text, or an enum case's or a field's
     * label). A text with a count is given it as `$count`: it fills
     * `{count}` and picks the plural form. A bracket holding a text is
     * written in `$language` too.
     *
     * @param list<PlaceholderValue> $values
     */
    public function text(
        LocalizedString $text,
        Language $language,
        ?int $count = null,
        array $values = [],
        ?LocalizedStringPart $part = null,
    ): string {
        $map = $this->catalog->mapOf(text: $text);
        $part ??= $map->parts[0];
        $words =
            $this->formWords(
                map: $map,
                language: $language,
                part: $part,
                name: $text->name,
                count: $count,
            )
            ?? (
                $language === Language::ENGLISH
                    ? null
                    : $this->formWords(
                        map: $map,
                        language: Language::ENGLISH,
                        part: $part,
                        name: $text->name,
                        count: $count,
                    )
            );
        if ($words === null) {
            return $text->name;
        }
        if ($count === null && $values === []) {
            return $words;
        }
        $filled = [];
        if ($count !== null) {
            $filled[self::COUNT_PLACEHOLDER] =
                $language->formatInteger(
                    number: $count,
                );
        }
        foreach ($values as $value) {
            $filled['{' . $value->placeholder->value . '}'] = $this->valueIn(
                value: $value->value,
                language: $language,
            );
        }
        return strtr($words, $filled);
    }

    /**
     * The words of `$name`'s `$part` in `$language` for `$count`: its
     * plural form there, else its OTHER form; null when it has neither.
     * Only a language a text has no words in at all asks for English, so
     * a page that lacks nothing reads only its own language's maps.
     */
    private function formWords(
        LocalizedStringMap $map,
        Language $language,
        LocalizedStringPart $part,
        string $name,
        ?int $count,
    ): ?string {
        $forms = $this->mapWords(map: $map, language: $language)[$part->value]
        ?? [];
        $category = $count === null
            ? PluralCategory::OTHER
            : $language->pluralCategory(count: $count);
        return (
            $forms[$category->value][$name]
                ?? $forms[PluralCategory::OTHER->value][$name]
                ?? null
        );
    }

    /**
     * `$text`'s words in `$language` as they are written, its map's first
     * part, with no brackets filled; null while none are written, never
     * English in their place. For words kept as data, which must never
     * keep the English or the case's name text() gives for words not
     * written yet.
     */
    public function written(
        LocalizedString $text,
        Language $language,
    ): ?string {
        $map = $this->catalog->mapOf(text: $text);
        $forms = $this->mapWords(
            map: $map,
            language: $language,
        )[$map->parts[0]->value] ?? [];
        return $forms[PluralCategory::OTHER->value][$text->name] ?? null;
    }

    /** What one bracket holds, written in `$language`. */
    private function valueIn(
        int|Verbatim|LocalizedString|LocalizedText|LocalizedSentences|ReadableDate|ReadableTime|ReadableDuration|ReadableMoney|ReadableBytes $value,
        Language $language,
    ): string {
        return match (true) {
            is_int(value: $value) => $language->formatInteger(number: $value),
            $value instanceof Verbatim => $value->value,
            $value instanceof LocalizedString => $this->text(
                text: $value,
                language: $language,
            ),
            $value instanceof LocalizedText => $this->text(
                text: $value->text,
                language: $language,
                count: $value->count,
                values: $value->values,
                part: $value->part,
            ),
            $value instanceof LocalizedSentences => implode(
                separator: $language->sentenceSeparator(),
                array: array_map(
                    callback: fn(LocalizedString|LocalizedText $sentence): string => $this->valueIn(
                        value: $sentence,
                        language: $language,
                    ),
                    array: $value->sentences,
                ),
            ),
            $value instanceof ReadableDate => $this->readableDate(
                pointInTime: $value->pointInTime,
                language: $language,
            ),
            $value instanceof ReadableTime => $this->readableTime(
                pointInTime: $value->pointInTime,
                language: $language,
            ),
            $value instanceof ReadableDuration => $this->readableDuration(
                seconds: $value->seconds,
                language: $language,
            ),
            $value instanceof ReadableMoney => $this->readableMoney(
                money: $value,
                language: $language,
            ),
            $value instanceof ReadableBytes => $this->readableBytes(
                bytes: $value->bytes,
                language: $language,
            ),
        };
    }

    /**
     * Whether `$text` has `$part`: a part its map gives the name (a map
     * that lists its cases gives none to the others, and a field whose
     * help is its description has no help of its own), which a part the
     * map makes optional (a field's own help) is once its English is
     * written. A part a name does not have is nothing to draw, never a
     * missing text.
     */
    public function hasPart(
        LocalizedString $text,
        LocalizedStringPart $part,
    ): bool {
        $map = $this->catalog->mapOf(text: $text);
        $mapGivesIt =
            $map->hasPart(part: $part)
            && isset($map->caseNames[$text->name])
            && !(
                $part === LocalizedStringPart::HELP
                && $map->helpIsDescription(caseName: $text->name)
            );
        if (!$mapGivesIt) {
            return false;
        }
        if (!$map->optional(part: $part)) {
            return true;
        }
        $forms = $this->mapWords(
            map: $map,
            language: Language::ENGLISH,
        )[$part->value] ?? [];
        foreach ($forms as $names) {
            if (isset($names[$text->name])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Which of the field `$field`'s texts is the help under it on a form:
     * its description, where its map says its help is its description;
     * else its own help, once that has English; else null, for none.
     */
    public function helpPart(LocalizedString $field): ?LocalizedStringPart
    {
        if ($this->catalog->mapOf(text: $field)->helpIsDescription(
            caseName: $field->name,
        )) {
            return LocalizedStringPart::DESCRIPTION;
        }
        return $this->hasPart(text: $field, part: LocalizedStringPart::HELP)
            ? LocalizedStringPart::HELP
            : null;
    }

    /**
     * A text's words in `$language` with its brackets left for the page
     * scripts to fill: for a text with a count, its words by each plural
     * form it has a row for, named as Unicode names them ("one",
     * "other"), which the scripts pick from with Intl.PluralRules, falling
     * to "other". As text() gives them, a text with no words in
     * `$language` is in English, and a counted text with no OTHER form
     * there has English's forms for the ones it lacks; a text with no
     * English either is its case's name. A counted text wholly in English
     * says so with SCRIPT_PLURAL_LANGUAGE ("plural_language": "en"), no
     * plural form's name, so the scripts pick its form by English's rules,
     * as text() does, and not by the page language's.
     *
     * @return string|array<string, string>
     */
    public function scriptWords(
        LocalizedString $text,
        Language $language,
    ): string|array {
        $map = $this->catalog->mapOf(text: $text);
        if (!$map->spec(caseName: $text->name)->counted) {
            // The map's first part, as scriptForms() reads it: a value enum's sentence, such as a voice fallback's, is its label.
            return $this->text(text: $text, language: $language);
        }
        $words = $this->scriptForms(
            map: $map,
            language: $language,
            name: $text->name,
        );
        if (!isset($words['other']) && $language !== Language::ENGLISH) {
            $english = $this->scriptForms(
                map: $map,
                language: Language::ENGLISH,
                name: $text->name,
            );
            if ($words === [] && $english !== []) {
                $english[self::SCRIPT_PLURAL_LANGUAGE] = Language::ENGLISH->tag();
            }
            $words += $english;
        }
        return $words === [] ? $text->name : $words;
    }

    /**
     * A counted text's words in `$language` by each plural form it has a
     * row for, named as Unicode names them.
     *
     * @return array<string, string>
     */
    private function scriptForms(
        LocalizedStringMap $map,
        Language $language,
        string $name,
    ): array {
        $forms = $this->mapWords(
            map: $map,
            language: $language,
        )[LocalizedStringPart::TEXT->value] ?? [];
        $words = [];
        foreach (PluralCategory::cases() as $category) {
            if (isset($forms[$category->value][$name])) {
                $words[strtolower(string: $category->name)] = $forms[$category->value][$name];
            }
        }
        return $words;
    }

    /**
     * A day as `$language` writes it, in its calendar and digits ("15 Nov
     * 2025"): in UTC, or on the clock `$utcOffsetMinutes` from it.
     */
    public function readableDate(
        PointInTime $pointInTime,
        Language $language,
        int $utcOffsetMinutes = 0,
    ): string {
        $date = $language
            ->calendar()
            ->dateOf(
                pointInTime: PointInTime::fromUnixSeconds(
                    unixSeconds: $pointInTime->unixSeconds() + ($utcOffsetMinutes * 60),
                ),
            );
        return $this->text(
            text: DateLocalizedString::READABLE_DATE,
            language: $language,
            values: [
                DateTimePlaceholder::DAY->holding(
                    value: new Verbatim(
                        value: $language->digits(number: $date->day),
                    ),
                ),
                DateTimePlaceholder::MONTH_NAME->holding(
                    value: DateLocalizedString::month(month: $date->month),
                ),
                DateTimePlaceholder::MONTH_NUMBER->holding(
                    value: new Verbatim(
                        value: $language->digits(number: $date->month),
                    ),
                ),
                DateTimePlaceholder::YEAR->holding(
                    value: new Verbatim(
                        value: $language->digits(number: $date->year),
                    ),
                ),
            ],
        );
    }

    /**
     * How long a span of seconds is, in its largest whole unit, as
     * `$language` writes it ("3 days", or "just now" under a second),
     * counted back from now so months are the calendar's, as the page
     * scripts write a duration too.
     */
    public function readableDuration(int $seconds, Language $language): string
    {
        $now = time();
        $difference = new DateTimeImmutable(
            datetime: '@' . ($now - $seconds),
        )->diff(targetObject: new DateTimeImmutable(datetime: '@' . $now));
        $units = [
            [$difference->y, DurationsLocalizedString::YEARS],
            [$difference->m, DurationsLocalizedString::MONTHS],
            [$difference->d, DurationsLocalizedString::DAYS],
            [$difference->h, DurationsLocalizedString::HOURS],
            [$difference->i, DurationsLocalizedString::MINUTES],
            [$difference->s, DurationsLocalizedString::SECONDS],
        ];
        foreach ($units as [$amount, $unit]) {
            if ($amount > 0) {
                return $this->text(
                    text: $unit,
                    language: $language,
                    count: $amount,
                );
            }
        }
        return $this->text(
            text: DurationsLocalizedString::JUST_NOW,
            language: $language,
        );
    }

    /**
     * An amount of money as `$language` writes it: the amount in its
     * digits, grouping and decimal mark, with as many decimals as the
     * currency has (none for the yen), then the currency's ISO 4217 code,
     * by the language's Money text ("12.00 USD", "12,00 USD", "1,200 JPY").
     * Never a symbol: a code says which currency, wherever it is read.
     */
    public function readableMoney(
        ReadableMoney $money,
        Language $language,
    ): string {
        return $this->text(
            text: MoneyLocalizedString::READABLE_MONEY,
            language: $language,
            values: [
                QuantityPlaceholder::AMOUNT->holding(
                    value: new Verbatim(
                        value: $language->formatDecimal(
                            minorUnits: $money->amount,
                            decimals: $money->minorUnitDigits,
                        ),
                    ),
                ),
                QuantityPlaceholder::CURRENCY->holding(
                    value: new Verbatim(value: $money->currencyCode),
                ),
            ],
        );
    }

    /**
     * A size in bytes as `$language` writes it, in binary units: two
     * decimals under 10, one under 100, none above, and whole bytes as
     * they are ("1.23 MiB", "1,23 MiB"), by the language's text for its
     * unit.
     */
    public function readableBytes(int|float $bytes, Language $language): string
    {
        $units = [
            BytesLocalizedString::BYTES,
            BytesLocalizedString::KIBIBYTES,
            BytesLocalizedString::MEBIBYTES,
            BytesLocalizedString::GIBIBYTES,
            BytesLocalizedString::TEBIBYTES,
            BytesLocalizedString::PEBIBYTES,
        ];
        $index = 0;
        $value = (float)max(0, $bytes);
        while ($value >= 1024.0 && $index < count($units) - 1) {
            $value /= 1024.0;
            $index++;
        }
        // Whole bytes never take decimals, a reason apart from the default's.
        $decimals = match (true) {
            $index === 0 => 0,
            $value < 10 => 2,
            $value < 100 => 1,
            default => 0,
        };
        return $this->text(
            text: $units[$index],
            language: $language,
            values: [
                QuantityPlaceholder::SIZE->holding(
                    value: new Verbatim(
                        value: $language->formatDecimal(
                            minorUnits: (int)round(
                                num: $value * (10 ** $decimals),
                            ),
                            decimals: $decimals,
                        ),
                    ),
                ),
            ],
        );
    }

    /**
     * A moment to the minute as `$language` writes it, in UTC ("15 Nov
     * 2025, 16:29 UTC"); or on the clock `$utcOffsetMinutes` from UTC, its
     * "UTC" written with the offset ("15 Nov 2025, 18:29 UTC+2"), as
     * core.js formatTime() writes it, so the one time text serves both.
     */
    public function readableTime(
        PointInTime $pointInTime,
        Language $language,
        int $utcOffsetMinutes = 0,
    ): string {
        $unixSeconds = $pointInTime->unixSeconds() + ($utcOffsetMinutes * 60);
        $words = $this->text(
            text: DateLocalizedString::READABLE_TIME,
            language: $language,
            values: [
                DateTimePlaceholder::DATE->holding(
                    value: new Verbatim(
                        value: $this->readableDate(
                            pointInTime: $pointInTime,
                            language: $language,
                            utcOffsetMinutes: $utcOffsetMinutes,
                        ),
                    ),
                ),
                DateTimePlaceholder::HOUR->holding(
                    value: new Verbatim(
                        value: $language->digits(
                            number: (int)gmdate(
                                format: 'G',
                                timestamp: $unixSeconds,
                            ),
                            width: 2,
                        ),
                    ),
                ),
                DateTimePlaceholder::MINUTE->holding(
                    value: new Verbatim(
                        value: $language->digits(
                            number: (int)gmdate(
                                format: 'i',
                                timestamp: $unixSeconds,
                            ),
                            width: 2,
                        ),
                    ),
                ),
            ],
        );
        if ($utcOffsetMinutes === 0) {
            return $words;
        }
        $offset = $this->utcOffsetWords(
            utcOffsetMinutes: $utcOffsetMinutes,
            language: $language,
        );
        // Every language writes the zone as "UTC"; a time text that does not still says which clock it is on.
        return str_contains(haystack: $words, needle: 'UTC')
            ? preg_replace(pattern: '/UTC/', replacement: $offset, subject: $words, limit: 1)
            : "{$words} {$offset}";
    }

    /**
     * An offset from UTC as it is written everywhere, in `$language`'s
     * digits: UTC, UTC+1, UTC−7, UTC+5:30 (core.js utcOffsetWords()).
     */
    public function utcOffsetWords(
        int $utcOffsetMinutes,
        Language $language,
    ): string {
        if ($utcOffsetMinutes === 0) {
            return 'UTC';
        }
        $sign = $utcOffsetMinutes > 0 ? '+' : '−';
        $hours = intdiv(abs(num: $utcOffsetMinutes), 60);
        $minutes = abs(num: $utcOffsetMinutes) % 60;
        return (
            'UTC'
                . $sign
                . $language->digits(number: $hours)
                . ($minutes === 0 ? '' : ':' . $language->digits(number: $minutes, width: 2))
        );
    }

    /**
     * The words of `$map` in `$language`, by part, plural category and
     * name, as the store holds them; none while it can't read them.
     *
     * @return array<int, array<int, array<string, string>>>
     */
    private function mapWords(
        LocalizedStringMap $map,
        Language $language,
    ): array {
        return (
            $this->store->mapWords(
                language: $language,
                owner: $map->owner,
                map: $map->name,
            ) ?? []
        );
    }
}
