<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\definition;

use LogicException;
use ReflectionAttribute;
use ReflectionEnum;
use ZanHosting\ZanLingo\_attribute\Counted;
use ZanHosting\ZanLingo\_attribute\HelpIsDescription;
use ZanHosting\ZanLingo\_attribute\Localized;
use ZanHosting\ZanLingo\_attribute\Placeholders;
use ZanHosting\ZanLingo\_enum\LocalizedStringKind;
use ZanHosting\ZanLingo\_interface\LocalizedString;
use ZanHosting\ZanLingo\_interface\LocalizedStringKinds;
use ZanHosting\ZanLingo\_interface\LocalizedStringSiteOrPackage;
use ZanHosting\ZanUtils\_interface\Field;
use function array_flip;
use function array_map;
use function array_unique;
use function count;
use function in_array;
use function str_ends_with;
use function strlen;
use function substr;

/**
 * Defines a group of related localized strings: site or package name, backing enum class,
 * supported kinds, and placeholder/plural rules. Attributes on the enum declare
 * the enum definition (`declaredBy()`), and the enum name is the enum's short name without
 * a `LocalizedString` suffix (e.g., `SignIn` for `SignInLocalizedString`).
 * Built once at worker startup by `LocalizedStringCatalog`. If an enum marks
 * specific cases with `Localized`, only those cases are treated as texts.
 * Every entry has all required `kinds`; `optionalKinds` apply only once their
 * English text exists. A field's help text is its description if marked
 * `HelpIsDescription`, otherwise its own help text if English exists, or none.
 */
final readonly class LocalizedStringEnumDefinition
{
    /** Suffix stripped from standalone text enum names to derive the enum name. */
    private const string ENUM_SUFFIX = 'LocalizedString';

    /**
     * Site or package name (first scope): an application key (such as a site name)
     * or a package name with its vendor (`example.package`).
     */
    public string $siteOrPackageName;

    /** Enum name (second scope), such as `SignIn`. */
    public string $enumName;

    /** @var class-string<LocalizedString> Enum whose cases identify this enum definition's texts. */
    public string $enumClass;

    /**
     * @var list<LocalizedStringKind> Kinds allowed for entries, in translation-tool
     *     display order (required kinds first, then optional kinds).
     */
    public array $kinds;

    /** @var list<LocalizedStringKind> Optional kinds included only once their English text exists. */
    public array $optionalKinds;

    /** @var array<string, LocalizedStringSpec> Placeholder and plural rules keyed by case name; omitted cases accept nothing. */
    private array $specs;

    /** @var array<string, int> Case names included in this enum definition (all cases, or only those marked `Localized`). */
    public array $caseNames;

    /** @var array<string, true> Case names whose description serves as their help text, stored as array keys. */
    private array $helpIsDescriptionNames;

    /** Default spec for undeclared texts (no placeholders, not counted). */
    private LocalizedStringSpec $plain;

    /**
     * Builds the name of a package (`vendor.package`, e.g.,
     * `zanhosting.zanlingo`), preventing collisions between vendors or sites.
     */
    public static function packageName(string $vendor, string $package): string
    {
        return "{$vendor}.{$package}";
    }

    /**
     * @param class-string<LocalizedString> $enumClass
     * @param list<LocalizedStringKind> $kinds The kinds every case has.
     * @param list<LocalizedStringKind> $optionalKinds The kinds a case may
     *     go without: a field's own help, an operation's description
     *     beside its summary.
     * @param array<string, LocalizedStringSpec> $specs Keyed by the case's name.
     * @param list<LocalizedString>|null $cases The cases that are texts,
     *     when not every case of `$enumClass` is; null for every case.
     * @param list<LocalizedString> $helpIsDescription The fields whose
     *     help, under them on every form, is their description.
     */
    public function __construct(
        string $siteOrPackageName,
        string $enumName,
        string $enumClass,
        array $kinds = [LocalizedStringKind::TEXT],
        array $optionalKinds = [],
        array $specs = [],
        ?array $cases = null,
        array $helpIsDescription = [],
    ) {
        $this->enumName = $enumName;
        $this->siteOrPackageName = $siteOrPackageName;
        $this->enumClass = $enumClass;
        $everyKind = [...$kinds, ...$optionalKinds];
        $kindValues = array_map(
            callback: static fn(LocalizedStringKind $kind): int => $kind->value,
            array: $everyKind,
        );
        $namesEachKindOnce =
            $kinds !== []
            && count(value: array_unique(array: $kindValues)) === count(
                value: $everyKind,
            );
        if (!$namesEachKindOnce) {
            throw new LogicException(
                message: "{$enumClass} must name each of its kinds once, with at least one that every case has.",
            );
        }
        $this->kinds = $everyKind;
        $this->optionalKinds = $optionalKinds;
        $this->caseNames = array_flip(
            array: array_map(
                callback: static fn(LocalizedString $case): string => $case->name,
                array: $cases ?? $enumClass::cases(),
            ),
        );
        foreach ($specs as $caseName => $spec) {
            if (!isset($this->caseNames[$caseName])) {
                throw new LogicException(
                    message: "{$enumClass} declares what '{$caseName}' takes, which is no text of it.",
                );
            }
        }
        $this->specs = $specs;
        $helpIsDescriptionNames = [];
        foreach ($helpIsDescription as $field) {
            $heldByThisDefinition =
                $field instanceof $enumClass
                && isset($this->caseNames[$field->name]);
            if (!$heldByThisDefinition) {
                throw new LogicException(
                    message: "{$enumClass} marks '{$field->name}' HelpIsDescription, which is no text of it.",
                );
            }
            $helpIsDescriptionNames[$field->name] = true;
        }
        $everyCaseHasADescription = in_array(
            needle: LocalizedStringKind::DESCRIPTION,
            haystack: $kinds,
            strict: true,
        );
        if ($helpIsDescriptionNames !== [] && !$everyCaseHasADescription) {
            throw new LogicException(
                message: "{$enumClass} marks fields HelpIsDescription, so every case must have a description.",
            );
        }
        $this->helpIsDescriptionNames = $helpIsDescriptionNames;
        $this->plain = new LocalizedStringSpec();
    }

    /**
     * Builds a definition from the attributes on `$enumClass`: site or package name
     * (`LocalizedStringSiteOrPackage`), kinds (`LocalizedStringKinds` or kind defaults:
     * description for field enums, plain text for `<EnumName>LocalizedString` enums,
     * label for all others), and per-case attributes (`Placeholders`, `Counted`,
     * `Localized`, `HelpIsDescription`).
     *
     * @param class-string<LocalizedString> $enumClass
     */
    public static function declaredBy(string $enumClass): self
    {
        $enum = new ReflectionEnum(objectOrClass: $enumClass);
        $textsAttributes = $enum->getAttributes(
            name: LocalizedStringSiteOrPackage::class,
            flags: ReflectionAttribute::IS_INSTANCEOF,
        );
        if (count(value: $textsAttributes) !== 1) {
            throw new LogicException(
                message: "{$enumClass} names texts, so it must declare its site or package name once, by one attribute that is a "
                    . LocalizedStringSiteOrPackage::class
                    . '.',
            );
        }
        $declaredKinds = $enum->getAttributes(
            name: LocalizedStringKinds::class,
            flags: ReflectionAttribute::IS_INSTANCEOF,
        );
        if (count(value: $declaredKinds) > 1) {
            throw new LogicException(
                message: "{$enumClass} declares its kinds more than once.",
            );
        }
        $shortName = $enum->getShortName();
        $ownTexts = str_ends_with(
            haystack: $shortName,
            needle: self::ENUM_SUFFIX,
        );
        if ($declaredKinds !== []) {
            $declared = $declaredKinds[0]->newInstance();
            $kinds = $declared->kinds;
            $optionalKinds = $declared->optionalKinds;
        } else {
            $kinds = match (true) {
                $enum->implementsInterface(interface: Field::class) => [
                    LocalizedStringKind::DESCRIPTION,
                ],
                $ownTexts => [LocalizedStringKind::TEXT],
                default => [LocalizedStringKind::LABEL],
            };
            $optionalKinds = [];
        }
        $specs = [];
        $localized = [];
        $helpIsDescription = [];
        foreach ($enum->getCases() as $case) {
            $placeholders = $case->getAttributes(name: Placeholders::class);
            $counted = $case->getAttributes(name: Counted::class) !== [];
            if ($placeholders !== [] || $counted) {
                $specs[$case->name] = new LocalizedStringSpec(
                    counted: $counted,
                    placeholders: $placeholders === []
                        ? []
                        : $placeholders[0]->newInstance()->placeholders,
                );
            }
            /** @var LocalizedString $value The enum names texts, so each of its cases is one. */
            $value = $case->getValue();
            if ($case->getAttributes(name: Localized::class) !== []) {
                $localized[] = $value;
            }
            if ($case->getAttributes(name: HelpIsDescription::class) !== []) {
                $helpIsDescription[] = $value;
            }
        }
        return new self(
            siteOrPackageName: $textsAttributes[0]->newInstance()->siteOrPackageName,
            enumName: $ownTexts
                ? substr(
                    string: $shortName,
                    offset: 0,
                    length: -strlen(string: self::ENUM_SUFFIX),
                ) : $shortName,
            enumClass: $enumClass,
            kinds: $kinds,
            optionalKinds: $optionalKinds,
            specs: $specs,
            cases: $localized === [] ? null : $localized,
            helpIsDescription: $helpIsDescription,
        );
    }

    /** Returns the placeholder/plural spec for `$caseName`. */
    public function spec(string $caseName): LocalizedStringSpec
    {
        return $this->specs[$caseName] ?? $this->plain;
    }

    /** Returns true if this enum definition allows `$kind`. */
    public function hasKind(LocalizedStringKind $kind): bool
    {
        return in_array(needle: $kind, haystack: $this->kinds, strict: true);
    }

    /** Returns true if `$kind` is optional (requires English text to be active). */
    public function isOptional(LocalizedStringKind $kind): bool
    {
        return in_array(
            needle: $kind,
            haystack: $this->optionalKinds,
            strict: true,
        );
    }

    /** Returns true if `$caseName`'s description serves as its help text. */
    public function helpIsDescription(string $caseName): bool
    {
        return isset($this->helpIsDescriptionNames[$caseName]);
    }

    /**
     * Returns the kinds supported by `$caseName` in translation-tool display
     * order, omitting `HELP` when `HelpIsDescription` is set.
     *
     * @return list<LocalizedStringKind>
     */
    public function kindsOf(string $caseName): array
    {
        if (!$this->helpIsDescription(caseName: $caseName)) {
            return $this->kinds;
        }
        $kinds = [];
        foreach ($this->kinds as $kind) {
            if ($kind !== LocalizedStringKind::HELP) {
                $kinds[] = $kind;
            }
        }
        return $kinds;
    }
}
