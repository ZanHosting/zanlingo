<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_enum;

use ZanHosting\ZanUtils\_interface\SameInEveryLanguage;
use function array_find;
use function array_slice;
use function explode;
use function in_array;
use function intdiv;
use function str_pad;
use function strlen;
use function strtolower;
use function strtr;
use function substr;
use const STR_PAD_LEFT;

/**
 * Languages supported by ZanLingo (selected on 2026-11-07 from the top twenty
 * languages by internet users, plus European Portuguese and Traditional Chinese).
 * Each case is stored as a small integer and identified externally by its BCP 47
 * tag (used in `hreflang`, `<html lang>`, and `Content-Language`). When a
 * language has two variants, the larger variant uses the plain code because
 * `hreflang` does not accept UN M.49 region codes (`es-419`). Each case carries
 * its CLDR plural rules, integer formatting, text direction, and calendar.
 * Which of these languages a site renders its pages in is up to the site.
 */
enum Language: int implements SameInEveryLanguage
{
    case ENGLISH = 1;
    case CHINESE_SIMPLIFIED = 2;
    case CHINESE_TRADITIONAL = 3;
    case SPANISH_LATIN_AMERICA = 4;
    case SPANISH_SPAIN = 5;
    case ARABIC = 6;
    case HINDI = 7;
    case INDONESIAN = 8;
    case FRENCH = 9;
    case PORTUGUESE_BRAZIL = 10;
    case PORTUGUESE_PORTUGAL = 11;
    case RUSSIAN = 12;
    case BENGALI = 13;
    case JAPANESE = 14;
    case URDU = 15;
    case GERMAN = 16;
    case PERSIAN = 17;
    case VIETNAMESE = 18;
    case TURKISH = 19;
    case THAI = 20;
    case ITALIAN = 21;
    case KOREAN = 22;

    /** Portuguese-speaking countries that write Portugal's Portuguese (BCP 47 regions). */
    private const array PORTUGAL_PORTUGUESE_REGIONS = [
        'pt',
        'ao',
        'mz',
        'cv',
        'gw',
        'st',
        'tl',
        'mo',
    ];

    /** Chinese-speaking places that write Traditional characters (BCP 47 regions). */
    private const array TRADITIONAL_CHINESE_REGIONS = ['tw', 'hk', 'mo'];

    /** Persian's own digits (CLDR's `arabext`). */
    private const array PERSIAN_DIGITS = [
        '0' => '۰',
        '1' => '۱',
        '2' => '۲',
        '3' => '۳',
        '4' => '۴',
        '5' => '۵',
        '6' => '۶',
        '7' => '۷',
        '8' => '۸',
        '9' => '۹',
    ];

    /** Bengali's own digits (CLDR's `beng`). */
    private const array BENGALI_DIGITS = [
        '0' => '০',
        '1' => '১',
        '2' => '২',
        '3' => '৩',
        '4' => '৪',
        '5' => '৫',
        '6' => '৬',
        '7' => '৭',
        '8' => '৮',
        '9' => '৯',
    ];

    /** BCP 47 language tag used for `hreflang`, `<html lang>`, and `Content-Language`. */
    public function tag(): string
    {
        return match ($this) {
            self::ENGLISH => 'en',
            self::CHINESE_SIMPLIFIED => 'zh-Hans',
            self::CHINESE_TRADITIONAL => 'zh-Hant',
            self::SPANISH_LATIN_AMERICA => 'es',
            self::SPANISH_SPAIN => 'es-ES',
            self::ARABIC => 'ar',
            self::HINDI => 'hi',
            self::INDONESIAN => 'id',
            self::FRENCH => 'fr',
            self::PORTUGUESE_BRAZIL => 'pt',
            self::PORTUGUESE_PORTUGAL => 'pt-PT',
            self::RUSSIAN => 'ru',
            self::BENGALI => 'bn',
            self::JAPANESE => 'ja',
            self::URDU => 'ur',
            self::GERMAN => 'de',
            self::PERSIAN => 'fa',
            self::VIETNAMESE => 'vi',
            self::TURKISH => 'tr',
            self::THAI => 'th',
            self::ITALIAN => 'it',
            self::KOREAN => 'ko',
        };
    }

    /**
     * OpenID Connect `locale` tag shared with other apps, including the region
     * when a plain tag would be ambiguous (e.g., `es-419`, `pt-BR`). Accepted
     * back by `Language::forTag()`.
     */
    public function localeTag(): string
    {
        return match ($this) {
            self::SPANISH_LATIN_AMERICA => 'es-419',
            self::PORTUGUESE_BRAZIL => 'pt-BR',
            self::ENGLISH,
            self::CHINESE_SIMPLIFIED,
            self::CHINESE_TRADITIONAL,
            self::SPANISH_SPAIN,
            self::ARABIC,
            self::HINDI,
            self::INDONESIAN,
            self::FRENCH,
            self::PORTUGUESE_PORTUGAL,
            self::RUSSIAN,
            self::BENGALI,
            self::JAPANESE,
            self::URDU,
            self::GERMAN,
            self::PERSIAN,
            self::VIETNAMESE,
            self::TURKISH,
            self::THAI,
            self::ITALIAN,
            self::KOREAN,
                => $this->tag(),
        };
    }

    /** Open Graph `og:locale` identifier (`ll_TT`) used for social link previews. */
    public function openGraphLocale(): string
    {
        return match ($this) {
            self::ENGLISH => 'en_US',
            self::CHINESE_SIMPLIFIED => 'zh_CN',
            self::CHINESE_TRADITIONAL => 'zh_TW',
            self::SPANISH_LATIN_AMERICA => 'es_LA',
            self::SPANISH_SPAIN => 'es_ES',
            self::ARABIC => 'ar_AR',
            self::HINDI => 'hi_IN',
            self::INDONESIAN => 'id_ID',
            self::FRENCH => 'fr_FR',
            self::PORTUGUESE_BRAZIL => 'pt_BR',
            self::PORTUGUESE_PORTUGAL => 'pt_PT',
            self::RUSSIAN => 'ru_RU',
            self::BENGALI => 'bn_IN',
            self::JAPANESE => 'ja_JP',
            self::URDU => 'ur_PK',
            self::GERMAN => 'de_DE',
            self::PERSIAN => 'fa_IR',
            self::VIETNAMESE => 'vi_VN',
            self::TURKISH => 'tr_TR',
            self::THAI => 'th_TH',
            self::ITALIAN => 'it_IT',
            self::KOREAN => 'ko_KR',
        };
    }

    /** Autonym displayed in language pickers (identical across all locales, not a localized string). */
    public function ownName(): string
    {
        return match ($this) {
            self::ENGLISH => 'English',
            self::CHINESE_SIMPLIFIED => '简体中文',
            self::CHINESE_TRADITIONAL => '繁體中文',
            self::SPANISH_LATIN_AMERICA => 'Español (Latinoamérica)',
            self::SPANISH_SPAIN => 'Español (España)',
            self::ARABIC => 'العربية',
            self::HINDI => 'हिन्दी',
            self::INDONESIAN => 'Bahasa Indonesia',
            self::FRENCH => 'Français',
            self::PORTUGUESE_BRAZIL => 'Português (Brasil)',
            self::PORTUGUESE_PORTUGAL => 'Português (Portugal)',
            self::RUSSIAN => 'Русский',
            self::BENGALI => 'বাংলা',
            self::JAPANESE => '日本語',
            self::URDU => 'اردو',
            self::GERMAN => 'Deutsch',
            self::PERSIAN => 'فارسی',
            self::VIETNAMESE => 'Tiếng Việt',
            self::TURKISH => 'Türkçe',
            self::THAI => 'ไทย',
            self::ITALIAN => 'Italiano',
            self::KOREAN => '한국어',
        };
    }

    /** Its own name, as a form's choice of languages lists it. */
    public function label(): string
    {
        return $this->ownName();
    }

    public function direction(): TextDirection
    {
        return match ($this) {
            self::ARABIC, self::URDU, self::PERSIAN => TextDirection::RIGHT_TO_LEFT,
            self::ENGLISH,
            self::CHINESE_SIMPLIFIED,
            self::CHINESE_TRADITIONAL,
            self::SPANISH_LATIN_AMERICA,
            self::SPANISH_SPAIN,
            self::HINDI,
            self::INDONESIAN,
            self::FRENCH,
            self::PORTUGUESE_BRAZIL,
            self::PORTUGUESE_PORTUGAL,
            self::RUSSIAN,
            self::BENGALI,
            self::JAPANESE,
            self::GERMAN,
            self::VIETNAMESE,
            self::TURKISH,
            self::THAI,
            self::ITALIAN,
            self::KOREAN,
                => TextDirection::LEFT_TO_RIGHT,
        };
    }

    /** Separator placed between joined sentences: empty for Chinese and Japanese, a space otherwise. */
    public function sentenceSeparator(): string
    {
        return match ($this) {
            self::CHINESE_SIMPLIFIED, self::CHINESE_TRADITIONAL, self::JAPANESE => '',
            self::ENGLISH,
            self::SPANISH_LATIN_AMERICA,
            self::SPANISH_SPAIN,
            self::ARABIC,
            self::HINDI,
            self::INDONESIAN,
            self::FRENCH,
            self::PORTUGUESE_BRAZIL,
            self::PORTUGUESE_PORTUGAL,
            self::RUSSIAN,
            self::BENGALI,
            self::URDU,
            self::GERMAN,
            self::PERSIAN,
            self::VIETNAMESE,
            self::TURKISH,
            self::THAI,
            self::ITALIAN,
            self::KOREAN,
                => ' ',
        };
    }

    /** Returns the calendar used to format dates in this language. */
    public function calendar(): Calendar
    {
        return match ($this) {
            self::PERSIAN => Calendar::SOLAR_HIJRI,
            self::THAI => Calendar::BUDDHIST,
            self::ENGLISH,
            self::CHINESE_SIMPLIFIED,
            self::CHINESE_TRADITIONAL,
            self::SPANISH_LATIN_AMERICA,
            self::SPANISH_SPAIN,
            self::ARABIC,
            self::HINDI,
            self::INDONESIAN,
            self::FRENCH,
            self::PORTUGUESE_BRAZIL,
            self::PORTUGUESE_PORTUGAL,
            self::RUSSIAN,
            self::BENGALI,
            self::JAPANESE,
            self::URDU,
            self::GERMAN,
            self::VIETNAMESE,
            self::TURKISH,
            self::ITALIAN,
            self::KOREAN,
                => Calendar::GREGORIAN,
        };
    }

    /**
     * Returns the CLDR plural category for integer `$count` (CLDR 46, cardinal integers).
     */
    public function pluralCategory(int $count): PluralCategory
    {
        $whole = $count < 0 ? -$count : $count;
        $lastDigit = $whole % 10;
        $lastTwoDigits = $whole % 100;
        $exactMillions = $whole !== 0 && $whole % 1_000_000 === 0;
        return match ($this) {
            self::CHINESE_SIMPLIFIED,
            self::CHINESE_TRADITIONAL,
            self::INDONESIAN,
            self::JAPANESE,
            self::VIETNAMESE,
            self::THAI,
            self::KOREAN,
                => PluralCategory::OTHER,
            self::ENGLISH, self::GERMAN, self::URDU, self::TURKISH => $whole
                === 1
                    ? PluralCategory::ONE
                    : PluralCategory::OTHER,
            self::HINDI, self::BENGALI, self::PERSIAN => $whole <= 1
                ? PluralCategory::ONE
                : PluralCategory::OTHER,
            self::FRENCH, self::PORTUGUESE_BRAZIL => match (true) {
                $whole <= 1 => PluralCategory::ONE,
                $exactMillions => PluralCategory::MANY,
                default => PluralCategory::OTHER,
            },
            self::SPANISH_LATIN_AMERICA, self::SPANISH_SPAIN, self::PORTUGUESE_PORTUGAL, self::ITALIAN => match (true) {
                $whole === 1 => PluralCategory::ONE,
                $exactMillions => PluralCategory::MANY,
                default => PluralCategory::OTHER,
            },
            self::RUSSIAN => match (true) {
                $lastDigit === 1
                    && $lastTwoDigits !== 11
                    => PluralCategory::ONE,
                $lastDigit >= 2
                    && $lastDigit <= 4
                    && (
                        $lastTwoDigits < 12
                        || $lastTwoDigits > 14
                    )
                    => PluralCategory::FEW,
                default => PluralCategory::MANY,
            },
            self::ARABIC => match (true) {
                $whole === 0 => PluralCategory::ZERO,
                $whole === 1 => PluralCategory::ONE,
                $whole === 2 => PluralCategory::TWO,
                $lastTwoDigits >= 3
                    && $lastTwoDigits <= 10
                    => PluralCategory::FEW,
                $lastTwoDigits >= 11 => PluralCategory::MANY,
                default => PluralCategory::OTHER,
            },
        };
    }

    /**
     * @return list<PluralCategory> All plural categories integers can take in
     *     this language (the rows required for a counted string).
     */
    public function pluralCategories(): array
    {
        return match ($this) {
            self::CHINESE_SIMPLIFIED,
            self::CHINESE_TRADITIONAL,
            self::INDONESIAN,
            self::JAPANESE,
            self::VIETNAMESE,
            self::THAI,
            self::KOREAN,
                => [PluralCategory::OTHER],
            self::ENGLISH, self::GERMAN, self::URDU, self::TURKISH, self::HINDI, self::BENGALI, self::PERSIAN => [
                PluralCategory::ONE,
                PluralCategory::OTHER,
            ],
            self::FRENCH,
            self::PORTUGUESE_BRAZIL,
            self::SPANISH_LATIN_AMERICA,
            self::SPANISH_SPAIN,
            self::PORTUGUESE_PORTUGAL,
            self::ITALIAN,
                => [
                PluralCategory::ONE,
                PluralCategory::MANY,
                PluralCategory::OTHER,
            ],
            self::RUSSIAN => [
                PluralCategory::ONE,
                PluralCategory::FEW,
                PluralCategory::MANY,
            ],
            self::ARABIC => PluralCategory::cases(),
        };
    }

    /**
     * Formats an integer using this language's digits, grouping, and minus sign
     * (CLDR 48, verified against ICU 78 on 2026-11-07).
     */
    public function formatInteger(int $number): string
    {
        $grouped = $this->group(
            digits: (string)($number < 0 ? -$number : $number),
        );
        return (
            ($number < 0 ? $this->minusSign() : '')
                . $this->nativeDigits(
                    latinDigits: $grouped,
                )
        );
    }

    /**
     * Formats a fixed-point integer (such as currency minor units) with
     * `$decimals` fractional digits using this language's digits, grouping,
     * decimal mark, and minus sign. Delegates to `formatInteger()` when
     * `$decimals` is 0.
     */
    public function formatDecimal(int $minorUnits, int $decimals): string
    {
        if ($decimals <= 0) {
            return $this->formatInteger(number: $minorUnits);
        }
        $unit = 10 ** $decimals;
        $magnitude = $minorUnits < 0 ? -$minorUnits : $minorUnits;
        $whole = $this->group(digits: (string)intdiv($magnitude, $unit));
        $fraction = str_pad(
            string: (string)($magnitude % $unit),
            length: $decimals,
            pad_string: '0',
            pad_type: STR_PAD_LEFT,
        );
        return (
            ($minorUnits < 0 ? $this->minusSign() : '')
                . $this->nativeDigits(
                    latinDigits: $whole . $this->decimalMark() . $fraction,
                )
        );
    }

    /**
     * Formats an integer in this language's digits without grouping, left-padded
     * with zeros to at least `$width` digits (for years, days, hours like `09`).
     */
    public function digits(int $number, int $width = 1): string
    {
        return $this->nativeDigits(
            latinDigits: str_pad(
                string: (string)$number,
                length: $width,
                pad_string: '0',
                pad_type: STR_PAD_LEFT,
            ),
        );
    }

    /**
     * Matches a BCP 47 tag (such as `en-US`, `es-MX`, `zh-TW`, `pt-BR`) to a
     * supported language, or returns null if unsupported. The tag's region or
     * script picks between two variants of the same language.
     */
    public static function forTag(string $tag): ?self
    {
        $subtags = explode(separator: '-', string: strtolower(string: $tag));
        $primary = $subtags[0];
        $rest = array_slice($subtags, 1);
        return match ($primary) {
            'zh' => self::chineseFor(subtags: $rest),
            'es' => in_array(needle: 'es', haystack: $rest, strict: true)
                ? self::SPANISH_SPAIN
                : self::SPANISH_LATIN_AMERICA,
            'pt' => self::anyIn(
                subtags: $rest,
                among: self::PORTUGAL_PORTUGUESE_REGIONS,
            )
                    ? self::PORTUGUESE_PORTUGAL
                    : self::PORTUGUESE_BRAZIL,
            default => self::forPrimarySubtag(primary: $primary),
        };
    }

    /**
     * Traditional when the tag names that script, or a place that writes it
     * without naming Simplified (zh-TW, zh-Hant-HK); else Simplified.
     *
     * @param list<string> $subtags The tag's subtags after the language, lowercased.
     */
    private static function chineseFor(array $subtags): self
    {
        $namesTraditional = in_array(
            needle: 'hant',
            haystack: $subtags,
            strict: true,
        );
        $namesSimplified = in_array(
            needle: 'hans',
            haystack: $subtags,
            strict: true,
        );
        $inTraditionalPlace = self::anyIn(
            subtags: $subtags,
            among: self::TRADITIONAL_CHINESE_REGIONS,
        );
        return $namesTraditional || (!$namesSimplified && $inTraditionalPlace)
            ? self::CHINESE_TRADITIONAL
            : self::CHINESE_SIMPLIFIED;
    }

    private static function forPrimarySubtag(string $primary): ?self
    {
        return array_find(
            array: self::cases(),
            callback: static fn(self $language): bool => (
                $language->tag()
                === $primary
            ),
        );
    }

    /**
     * @param list<string> $subtags
     * @param list<string> $among
     */
    private static function anyIn(array $subtags, array $among): bool
    {
        foreach ($subtags as $subtag) {
            if (in_array(needle: $subtag, haystack: $among, strict: true)) {
                return true;
            }
        }
        return false;
    }

    /** Formats an integer with this language's grouping while keeping Latin digits. */
    private function group(string $digits): string
    {
        if (strlen(string: $digits) < 4) {
            return $digits;
        }
        $separator = $this->groupSeparator();
        $groupSize = $this->groupsByIndianSystem() ? 2 : 3;
        $grouped = substr(string: $digits, offset: -3);
        $rest = substr(string: $digits, offset: 0, length: -3);
        while ($rest !== '') {
            $grouped =
                substr(string: $rest, offset: -$groupSize)
                . $separator
                . $grouped;
            $rest = substr(string: $rest, offset: 0, length: -$groupSize);
        }
        return $grouped;
    }

    /** Digit-grouping symbol for this language's default numbering system (CLDR). */
    private function groupSeparator(): string
    {
        return match ($this) {
            self::SPANISH_LATIN_AMERICA,
            self::SPANISH_SPAIN,
            self::GERMAN,
            self::ITALIAN,
            self::PORTUGUESE_BRAZIL,
            self::TURKISH,
            self::INDONESIAN,
            self::VIETNAMESE,
                => '.',
            self::FRENCH => "\u{202F}",
            self::RUSSIAN, self::PORTUGUESE_PORTUGAL => "\u{00A0}",
            self::PERSIAN => "\u{066C}",
            self::ENGLISH,
            self::CHINESE_SIMPLIFIED,
            self::CHINESE_TRADITIONAL,
            self::ARABIC,
            self::HINDI,
            self::BENGALI,
            self::JAPANESE,
            self::URDU,
            self::THAI,
            self::KOREAN,
                => ',',
        };
    }

    /**
     * Decimal separator for this language's default numbering system (CLDR):
     * a comma where grouping uses a period or space, Persian's decimal mark
     * for Persian digits, and a period elsewhere. Forms use it where a person
     * types a decimal (`Format::DECIMAL`).
     */
    public function decimalMark(): string
    {
        return match ($this) {
            self::SPANISH_LATIN_AMERICA,
            self::SPANISH_SPAIN,
            self::GERMAN,
            self::ITALIAN,
            self::PORTUGUESE_BRAZIL,
            self::TURKISH,
            self::INDONESIAN,
            self::VIETNAMESE,
            self::FRENCH,
            self::RUSSIAN,
            self::PORTUGUESE_PORTUGAL,
                => ',',
            self::PERSIAN => "\u{066B}",
            self::ENGLISH,
            self::CHINESE_SIMPLIFIED,
            self::CHINESE_TRADITIONAL,
            self::ARABIC,
            self::HINDI,
            self::BENGALI,
            self::JAPANESE,
            self::URDU,
            self::THAI,
            self::KOREAN,
                => '.',
        };
    }

    /** India's grouping: the last three digits, then pairs (12,34,567). */
    private function groupsByIndianSystem(): bool
    {
        return match ($this) {
            self::HINDI, self::BENGALI => true,
            self::ENGLISH,
            self::CHINESE_SIMPLIFIED,
            self::CHINESE_TRADITIONAL,
            self::SPANISH_LATIN_AMERICA,
            self::SPANISH_SPAIN,
            self::ARABIC,
            self::INDONESIAN,
            self::FRENCH,
            self::PORTUGUESE_BRAZIL,
            self::PORTUGUESE_PORTUGAL,
            self::RUSSIAN,
            self::JAPANESE,
            self::URDU,
            self::GERMAN,
            self::PERSIAN,
            self::VIETNAMESE,
            self::TURKISH,
            self::THAI,
            self::ITALIAN,
            self::KOREAN,
                => false,
        };
    }

    /** Minus sign; prefixed with an LRM in RTL languages so it stays left of the digits. */
    private function minusSign(): string
    {
        return match ($this) {
            self::PERSIAN => "\u{200E}\u{2212}",
            self::ARABIC, self::URDU => "\u{200E}-",
            self::ENGLISH,
            self::CHINESE_SIMPLIFIED,
            self::CHINESE_TRADITIONAL,
            self::SPANISH_LATIN_AMERICA,
            self::SPANISH_SPAIN,
            self::HINDI,
            self::INDONESIAN,
            self::FRENCH,
            self::PORTUGUESE_BRAZIL,
            self::PORTUGUESE_PORTUGAL,
            self::RUSSIAN,
            self::BENGALI,
            self::JAPANESE,
            self::GERMAN,
            self::VIETNAMESE,
            self::TURKISH,
            self::THAI,
            self::ITALIAN,
            self::KOREAN,
                => '-',
        };
    }

    /** Unicode locale extension numbering system (`-u-nu-`), matching `Intl.NumberFormat`. */
    public function unicodeNumberingSystem(): string
    {
        return match ($this) {
            self::PERSIAN => 'arabext',
            self::BENGALI => 'beng',
            self::ENGLISH,
            self::CHINESE_SIMPLIFIED,
            self::CHINESE_TRADITIONAL,
            self::SPANISH_LATIN_AMERICA,
            self::SPANISH_SPAIN,
            self::ARABIC,
            self::HINDI,
            self::INDONESIAN,
            self::FRENCH,
            self::PORTUGUESE_BRAZIL,
            self::PORTUGUESE_PORTUGAL,
            self::RUSSIAN,
            self::JAPANESE,
            self::URDU,
            self::GERMAN,
            self::VIETNAMESE,
            self::TURKISH,
            self::THAI,
            self::ITALIAN,
            self::KOREAN,
                => 'latn',
        };
    }

    /** Converts Latin digits to this language's default numbering system (CLDR). */
    private function nativeDigits(string $latinDigits): string
    {
        return match ($this) {
            self::PERSIAN => strtr($latinDigits, self::PERSIAN_DIGITS),
            self::BENGALI => strtr($latinDigits, self::BENGALI_DIGITS),
            self::ENGLISH,
            self::CHINESE_SIMPLIFIED,
            self::CHINESE_TRADITIONAL,
            self::SPANISH_LATIN_AMERICA,
            self::SPANISH_SPAIN,
            self::ARABIC,
            self::HINDI,
            self::INDONESIAN,
            self::FRENCH,
            self::PORTUGUESE_BRAZIL,
            self::PORTUGUESE_PORTUGAL,
            self::RUSSIAN,
            self::JAPANESE,
            self::URDU,
            self::GERMAN,
            self::VIETNAMESE,
            self::TURKISH,
            self::THAI,
            self::ITALIAN,
            self::KOREAN,
                => $latinDigits,
        };
    }
}
