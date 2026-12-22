# zanlingo

`zanlingo` is a PHP localization library for resolving user-facing copy into the reader's language. Use it in PHP applications and libraries that need typed translation catalogs, Unicode CLDR plural rules, named placeholders, and locale-aware formatting for numbers, dates, times, durations, money amounts, and byte sizes. It loads word maps from any `LocalizedStringStore`, such as the bundled `FileLocalizedStringStore` or your own database-backed store.

If a string doesn't have a translation in the requested language, `ZanLingo::text()` falls back to English while still formatting numbers, dates, and money according to the requested language's rules. If no English text exists either, it returns the enum case name so missing strings stay visible without throwing an error.

## Installation

```sh
composer require zanhosting/zanlingo
```

Requires PHP 8.5 or newer with the extensions `ctype`, `filter`, `json`, `mbstring`, and `sodium` (required through `zanhosting/zanutils`).

## Usage

### Build a catalog and resolve a text

Built-in word maps (`Date`, `Durations`, `Money`, and `Bytes`) ship in `words/{de,en,es,ja,pt}.php` and are available through `ZanLingo::mapFolder()`.

```php
use ZanHosting\ZanLingo\FileLocalizedStringStore;
use ZanHosting\ZanLingo\LocalizedStringCatalog;
use ZanHosting\ZanLingo\ZanLingo;
use ZanHosting\ZanLingo\_enum\Language;
use ZanHosting\ZanLingo\maps\_enum\DurationsLocalizedString;

$folders = [ZanLingo::mapFolder()];
$catalog = new LocalizedStringCatalog(folders: $folders);
$store = new FileLocalizedStringStore(folders: $folders);
$lingo = new ZanLingo(catalog: $catalog, store: $store);

echo $lingo->text(
    text: DurationsLocalizedString::DAYS,
    language: Language::ENGLISH,
    count: 3,
);
// "3 days"
```

### Format dates, times, durations, money, and byte sizes

```php
use ZanHosting\ZanLingo\TimeZones;
use ZanHosting\ZanLingo\_dto\ReadableMoney;
use ZanHosting\ZanLingo\_enum\Language;
use ZanHosting\ZanUtils\_dto\PointInTime;

$at = PointInTime::fromUnixSeconds(unixSeconds: 1763224140);
$offset = TimeZones::utcOffsetMinutesAt(name: 'Europe/Helsinki', at: $at);

echo $lingo->readableDate(pointInTime: $at, language: Language::ENGLISH, utcOffsetMinutes: $offset);
echo $lingo->readableTime(pointInTime: $at, language: Language::ENGLISH, utcOffsetMinutes: $offset);
echo $lingo->readableDuration(seconds: 7200, language: Language::ENGLISH);
echo $lingo->readableMoney(
    money: new ReadableMoney(amount: 1200, minorUnitDigits: 2, currencyCode: 'USD'),
    language: Language::ENGLISH,
);
echo $lingo->readableBytes(bytes: 1572864, language: Language::ENGLISH);
```

### Validate a package's word files

```php
use ZanHosting\ZanLingo\LocalizedStringWordsCheck;

$check = new LocalizedStringWordsCheck(catalog: $catalog);
$problems = $check->problems(folder: ZanLingo::mapFolder());
```

## Main components

- `ZanLingo`: Resolves localized texts (`text()`) and formats dates, times, durations, money, and byte sizes.
- `LocalizedStringCatalog`: Indexes enum-backed localized string definitions from one or more folders.
- `FileLocalizedStringStore`: Reads compiled PHP word files from disk (implements `LocalizedStringStore`).
- `LocalizedStringWordsCheck`: Audits a package's word files for missing or malformed entries.
- `TimeZones`: Looks up UTC offsets for IANA time zones at a given point in time.
- `_dto\ReadableMoney` and `_enum\Language`: Value object for monetary amounts and enum of supported languages.

## Security, contributing, and license

- **Security:** To report a vulnerability privately, follow the instructions in [SECURITY.md](SECURITY.md).
- **Contributing:** See [CONTRIBUTING.md](CONTRIBUTING.md) before opening a pull request.
- **License:** Licensed under the [Apache License 2.0](LICENSE).
