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
use ZanHosting\ZanLingo\_enum\LocalizedStringKind;
use ZanHosting\ZanLingo\_enum\PluralCategory;
use ZanHosting\ZanLingo\_enum\QuantityPlaceholder;
use ZanHosting\ZanLingo\_interface\LocalizedString;
use ZanHosting\ZanLingo\_interface\LocalizedStringPackage;
use ZanHosting\ZanLingo\_interface\LocalizedStringStore;
use ZanHosting\ZanLingo\definition\LocalizedStringEnumDefinition;
use ZanHosting\ZanLingo\texts\_enum\BytesLocalizedString;
use ZanHosting\ZanLingo\texts\_enum\DateLocalizedString;
use ZanHosting\ZanLingo\texts\_enum\DurationsLocalizedString;
use ZanHosting\ZanLingo\texts\_enum\MoneyLocalizedString;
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
 * Renders user-facing text in the reader's language. It loads one enum's words at a time
 * from a `LocalizedStringStore`, selects the appropriate plural form (falling
 * back to OTHER when missing), and substitutes placeholders formatted for the
 * reader's locale. Untranslated entries fall back to English (still formatted
 * for the reader's locale), and entries without English fall back to the enum
 * case name so pages never break. The English fallback is display-only; audit
 * tools inspect stored rows directly. Dates, times, durations, money, and sizes
 * are owned by `zanhosting.zanlingo` (Date, Durations, Money, Bytes).
 */
final class ZanLingo implements LocalizedStringPackage
{
    /**
     * Placeholder replaced by the item count, which also selects the plural form.
     *
     * @internal
     */
    public const string COUNT_PLACEHOLDER = '{count}';

    /**
     * Metadata key added by `browserWords()` when a counted text falls back entirely
     * to English, so client-side `localizedText()` selects plural forms using English rules.
     */
    public const string SCRIPT_PLURAL_LANGUAGE = 'plural_language';

    /**
     * @param LocalizedStringCatalog $catalog Catalog of the definitions of all text enums, built once.
     * @param LocalizedStringStore $store Backing store for translated strings.
     */
    public function __construct(
        public readonly LocalizedStringCatalog $catalog,
        private readonly LocalizedStringStore $store,
    ) {}

    /** Returns the package name for ZanLingo's built-in texts (`LocalizedStringEnumDefinition::packageName()`). */
    public static function siteOrPackageName(): string
    {
        return LocalizedStringEnumDefinition::packageName(
            vendor: 'zanhosting',
            package: 'zanlingo',
        );
    }

    /** Returns the folder descriptor for ZanLingo's built-in text enums and words files. */
    public static function textsFolder(): LocalizedStringFolder
    {
        return new LocalizedStringFolder(
            folder: __DIR__,
            namespace: __NAMESPACE__,
            wordsFolder: __DIR__
                . '/words',
        );
    }

    /**
     * Renders `$text` in `$language` with placeholders substituted. Uses `$kind`
     * when provided, or the enum definition's primary kind (plain text, label, etc.). Passing
     * `$count` fills `{count}` and selects the plural form. Nested localized values
     * inside placeholders are rendered in the same `$language`.
     *
     * @param list<PlaceholderValue> $values
     */
    public function text(
        LocalizedString $text,
        Language $language,
        ?int $count = null,
        array $values = [],
        ?LocalizedStringKind $kind = null,
    ): string {
        $enumDefinition = $this->catalog->enumDefinitionOf(text: $text);
        $kind ??= $enumDefinition->kinds[0];
        $words =
            $this->formWords(
                enumDefinition: $enumDefinition,
                language: $language,
                kind: $kind,
                name: $text->name,
                count: $count,
            )
            ?? (
                $language === Language::ENGLISH
                    ? null
                    : $this->formWords(
                        enumDefinition: $enumDefinition,
                        language: Language::ENGLISH,
                        kind: $kind,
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
     * Looks up `$name`'s `$kind` in `$language` for `$count`, falling back to the
     * OTHER plural form or null if neither exists. Callers only request English
     * when the target language has no text at all.
     */
    private function formWords(
        LocalizedStringEnumDefinition $enumDefinition,
        Language $language,
        LocalizedStringKind $kind,
        string $name,
        ?int $count,
    ): ?string {
        $forms = $this->enumWords(enumDefinition: $enumDefinition, language: $language)[$kind->value]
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
     * Returns the raw template string for `$text` in `$language` (first kind,
     * no placeholders substituted), or null if untranslated—never falling back
     * to English or the case name. Use this when storing text as data.
     */
    public function template(
        LocalizedString $text,
        Language $language,
    ): ?string {
        $enumDefinition = $this->catalog->enumDefinitionOf(text: $text);
        $forms = $this->enumWords(
            enumDefinition: $enumDefinition,
            language: $language,
        )[$enumDefinition->kinds[0]->value] ?? [];
        return $forms[PluralCategory::OTHER->value][$text->name] ?? null;
    }

    /** Formats a single placeholder value in `$language`. */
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
                kind: $value->kind,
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
     * Returns true if `$text` declares `$kind`. Optional kinds (such as a field's
     * own help text) count as present only once their English text exists.
     */
    public function hasKind(
        LocalizedString $text,
        LocalizedStringKind $kind,
    ): bool {
        $enumDefinition = $this->catalog->enumDefinitionOf(text: $text);
        $definitionGivesIt =
            $enumDefinition->hasKind(kind: $kind)
            && isset($enumDefinition->caseNames[$text->name])
            && !(
                $kind === LocalizedStringKind::HELP
                && $enumDefinition->helpIsDescription(caseName: $text->name)
            );
        if (!$definitionGivesIt) {
            return false;
        }
        if (!$enumDefinition->isOptional(kind: $kind)) {
            return true;
        }
        $forms = $this->enumWords(
            enumDefinition: $enumDefinition,
            language: Language::ENGLISH,
        )[$kind->value] ?? [];
        foreach ($forms as $names) {
            if (isset($names[$text->name])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Returns which kind serves as help text beneath `$field` on a form:
     * its description if marked `HelpIsDescription`, its own help if English
     * exists, or null.
     */
    public function helpKind(LocalizedString $field): ?LocalizedStringKind
    {
        if ($this->catalog->enumDefinitionOf(text: $field)->helpIsDescription(
            caseName: $field->name,
        )) {
            return LocalizedStringKind::DESCRIPTION;
        }
        return $this->hasKind(text: $field, kind: LocalizedStringKind::HELP)
            ? LocalizedStringKind::HELP
            : null;
    }

    /**
     * Returns `$text` in `$language` with placeholders intact for client-side scripts.
     * Counted strings return an array keyed by CLDR plural category names (`"one"`, `"other"`)
     * so scripts can select forms via `Intl.PluralRules`. Missing translations fall
     * back to English; if a counted string falls back entirely to English,
     * `SCRIPT_PLURAL_LANGUAGE` (`"plural_language": "en"`) is included so scripts
     * apply English plural rules.
     *
     * @return string|array<string, string>
     */
    public function browserWords(
        LocalizedString $text,
        Language $language,
    ): string|array {
        $enumDefinition = $this->catalog->enumDefinitionOf(text: $text);
        if (!$enumDefinition->spec(caseName: $text->name)->counted) {
            // The enum definition's first kind, as scriptForms() reads it: a value enum's sentence, such as a voice fallback's, is its label.
            return $this->text(text: $text, language: $language);
        }
        $words = $this->scriptForms(
            enumDefinition: $enumDefinition,
            language: $language,
            name: $text->name,
        );
        if (!isset($words['other']) && $language !== Language::ENGLISH) {
            $english = $this->scriptForms(
                enumDefinition: $enumDefinition,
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
     * Returns a counted string's translations in `$language`, keyed by lowercase
     * CLDR plural category name.
     *
     * @return array<string, string>
     */
    private function scriptForms(
        LocalizedStringEnumDefinition $enumDefinition,
        Language $language,
        string $name,
    ): array {
        $forms = $this->enumWords(
            enumDefinition: $enumDefinition,
            language: $language,
        )[LocalizedStringKind::TEXT->value] ?? [];
        $words = [];
        foreach (PluralCategory::cases() as $category) {
            if (isset($forms[$category->value][$name])) {
                $words[strtolower(string: $category->name)] = $forms[$category->value][$name];
            }
        }
        return $words;
    }

    /**
     * A day as `$language` writes it, in its calendar and digits ("Nov 15,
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
     * Formats a duration in seconds using its largest whole unit in `$language`
     * ("3 days", or "just now" under one second), counting back from the current
     * time so months match calendar lengths (matching the client-side helper).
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
     * Formats an amount of money in `$language` using its digits, grouping, and
     * decimal mark, with the currency's decimal precision (none for JPY) followed
     * by its ISO 4217 code ("12.00 USD", "12,00 USD", "1,200 JPY"). Never uses
     * currency symbols so the code is unambiguous everywhere.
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
                            minorUnits: $money->minorUnits,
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
     * Formats a byte count in `$language` using binary units: two decimals below
     * 10, one below 100, none at or above 100, and none for whole bytes
     * ("1.23 MiB", "1,23 MiB").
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
        // Whole bytes never take fractional digits.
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
     * Formats a timestamp to the minute in `$language`, either in UTC
     * ("Nov 15, 2025, 16:29 UTC") or shifted by `$utcOffsetMinutes`
     * ("Nov 15, 2025, 18:29 UTC+2").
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
        // Every language labels the zone "UTC"; if a template omits it, append the offset.
        return str_contains(haystack: $words, needle: 'UTC')
            ? preg_replace(pattern: '/UTC/', replacement: $offset, subject: $words, limit: 1)
            : "{$words} {$offset}";
    }

    /**
     * Formats a UTC offset using `$language`'s digits: UTC, UTC+1, UTC−7, UTC+5:30.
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
     * Fetches `$enumDefinition`'s translations in `$language` keyed by kind, plural category,
     * and case name, returning an empty array if the store cannot be read.
     *
     * @return array<int, array<int, array<string, string>>>
     */
    private function enumWords(
        LocalizedStringEnumDefinition $enumDefinition,
        Language $language,
    ): array {
        return (
            $this->store->enumWords(
                language: $language,
                siteOrPackageName: $enumDefinition->siteOrPackageName,
                enumName: $enumDefinition->enumName,
            ) ?? []
        );
    }
}
