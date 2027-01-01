# zanlingo

`zanlingo` is a PHP localization library for resolving user-facing copy into the reader's language. Use it in PHP applications and libraries that need typed translation catalogs, Unicode CLDR plural rules, named placeholders, and locale-aware formatting for numbers, dates, times, durations, money amounts, and byte sizes. It loads texts from any `LocalizedStringStore`, such as the bundled `FileLocalizedStringStore` or your own database-backed store.

If a string doesn't have a translation in the requested language, `ZanLingo::text()` falls back to English while still formatting numbers, dates, and money according to the requested language's rules. If no English text exists either, it returns the enum case name so missing strings stay visible without throwing an error.

## Installation

```sh
composer require zanhosting/zanlingo
```

ZanHosting's PHP libraries are released together under one version number, and libraries that use each other must have the same version. Update them all at once, because Composer can leave a library unchanged when you name only that one:

```sh
composer update "zanhosting/*"
```

Versions follow [Calendar Versioning](https://calver.org) as year, month, and count: `2026.12.0` is the first version of December 2026. Code that works with one version keeps working with every later version of the same year, unless a security fix makes a change unavoidable. Anything marked `@internal` can change in any version.

Requires PHP 8.5 or newer with the extensions `ctype`, `filter`, `json`, and `mbstring` (required through `zanhosting/zanutils`).

## Usage

### Building a catalog and resolving text

Built-in texts (`Date`, `Durations`, `Money`, and `Bytes`) ship in `words/{de,en,es,ja,pt}.php` and are available through `ZanLingo::textsFolder()`.

```php
use ZanHosting\ZanLingo\FileLocalizedStringStore;
use ZanHosting\ZanLingo\LocalizedStringCatalog;
use ZanHosting\ZanLingo\ZanLingo;
use ZanHosting\ZanLingo\_enum\Language;
use ZanHosting\ZanLingo\texts\_enum\DurationsLocalizedString;

$folders = [ZanLingo::textsFolder()];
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

The result is plain text. Neither the words nor the placeholder values are escaped for HTML, so a page that shows them must escape the result, for example with `htmlspecialchars()`.

### Formatting dates, times, durations, money, and byte sizes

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
    money: new ReadableMoney(minorUnits: 1200, minorUnitDigits: 2, currencyCode: 'USD'),
    language: Language::ENGLISH,
);
echo $lingo->readableBytes(bytes: 1572864, language: Language::ENGLISH);
```

### Validating word files

```php
use ZanHosting\ZanLingo\LocalizedStringWordsCheck;

$check = new LocalizedStringWordsCheck(catalog: $catalog);
$problems = $check->problems(folder: ZanLingo::textsFolder());
```

## Main components

- `ZanLingo`: Resolves localized texts (`text()`) and formats dates, times, durations, money, and byte sizes.
- `LocalizedStringCatalog`: Indexes enum-backed localized string definitions from one or more folders.
- `FileLocalizedStringStore`: Reads compiled PHP word files from disk (implements `LocalizedStringStore`).
- `LocalizedStringWordsCheck`: Audits a package's word files for missing or malformed entries.
- `TimeZones`: Looks up UTC offsets for IANA time zones at a given point in time.
- `_dto\ReadableMoney` and `_enum\Language`: Value object for monetary amounts and enum of supported languages.

Languages (`Language`), their calendars (`Language::calendar()`, a `Calendar`) and the kinds of text (`ZanLingo::helpKind()`, a `LocalizedStringKind`) can be added in any version, so a `match` on one of them needs a default.

## Security, contributing, and license

- **Security:** To report a vulnerability privately, follow the instructions in [SECURITY.md](SECURITY.md).
- **Contributing:** See [CONTRIBUTING.md](CONTRIBUTING.md) before opening a pull request.
- **License:** Licensed under the [Apache License 2.0](LICENSE).
