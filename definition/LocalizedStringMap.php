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
use ZanHosting\ZanLingo\_enum\LocalizedStringPart;
use ZanHosting\ZanLingo\_interface\LocalizedString;
use ZanHosting\ZanLingo\_interface\LocalizedStringOwner;
use ZanHosting\ZanLingo\_interface\LocalizedStringParts;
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
 * Defines a group of related localized strings: owner, backing enum class,
 * supported parts, and placeholder/plural rules. Attributes on the enum declare
 * the map (`declaredBy()`), and the map name is the enum's short name without
 * a `LocalizedString` suffix (e.g., `SignIn` for `SignInLocalizedString`).
 * Built once at worker startup by `LocalizedStringCatalog`. If an enum marks
 * specific cases with `Localized`, only those cases are treated as texts.
 * Every entry has all required `parts`; `optionalParts` apply only once their
 * English text exists. A field's help text is its description if marked
 * `HelpIsDescription`, otherwise its own help text if English exists, or none.
 */
final readonly class LocalizedStringMap
{
    /** Pattern for a package owner identifier: vendor, dot, package name (e.g., `zanhosting.zanlingo`). */
    public const string PACKAGE_OWNER_PATTERN = '[a-z][a-z0-9]*\\.[a-z][a-z0-9]*';

    /** Suffix stripped from standalone text enum names to derive the map name. */
    private const string ENUM_SUFFIX = 'LocalizedString';

    /**
     * Owner identifier (first scope): an application key (such as a site name)
     * or a vendor-qualified package key (`example.package`).
     */
    public string $owner;

    /** Map name (second scope), such as `SignIn`. */
    public string $name;

    /** @var class-string<LocalizedString> Enum whose cases identify this map's texts. */
    public string $names;

    /**
     * @var list<LocalizedStringPart> Parts allowed for entries, in translation-tool
     *     display order (required parts first, then optional parts).
     */
    public array $parts;

    /** @var list<LocalizedStringPart> Optional parts included only once their English text exists. */
    public array $optionalParts;

    /** @var array<string, LocalizedStringSpec> Placeholder and plural rules keyed by case name; omitted cases accept nothing. */
    public array $texts;

    /** @var array<string, int> Case names included in this map (all cases, or only those marked `Localized`). */
    public array $caseNames;

    /** @var array<string, true> Case names whose description serves as their help text, stored as array keys. */
    private array $helpIsDescriptionNames;

    /** Default spec for undeclared texts (no placeholders, not counted). */
    private LocalizedStringSpec $plain;

    /**
     * Builds the owner identifier for a package (`vendor.package`, e.g.,
     * `zanhosting.zanlingo`), preventing collisions between vendors or sites.
     */
    public static function packageOwner(string $vendor, string $package): string
    {
        return "{$vendor}.{$package}";
    }

    /**
     * @param class-string<LocalizedString> $names
     * @param list<LocalizedStringPart> $parts The parts every name has.
     * @param list<LocalizedStringPart> $optionalParts The parts a name may
     *     go without: a field's own help, an operation's description
     *     beside its summary.
     * @param array<string, LocalizedStringSpec> $texts Keyed by the case's name.
     * @param list<LocalizedString>|null $cases The cases that are texts,
     *     when not every case of `$names` is; null for every case.
     * @param list<LocalizedString> $helpIsDescription The fields whose
     *     help, under them on every form, is their description.
     */
    public function __construct(
        string $owner,
        string $name,
        string $names,
        array $parts = [LocalizedStringPart::TEXT],
        array $optionalParts = [],
        array $texts = [],
        ?array $cases = null,
        array $helpIsDescription = [],
    ) {
        $this->name = $name;
        $this->owner = $owner;
        $this->names = $names;
        $everyPart = [...$parts, ...$optionalParts];
        $partValues = array_map(
            callback: static fn(LocalizedStringPart $part): int => $part->value,
            array: $everyPart,
        );
        $namesEachPartOnce =
            $parts !== []
            && count(value: array_unique(array: $partValues)) === count(
                value: $everyPart,
            );
        if (!$namesEachPartOnce) {
            throw new LogicException(
                message: "{$names} must name each of its parts once, with at least one that every name has.",
            );
        }
        $this->parts = $everyPart;
        $this->optionalParts = $optionalParts;
        $this->caseNames = array_flip(
            array: array_map(
                callback: static fn(LocalizedString $case): string => $case->name,
                array: $cases ?? $names::cases(),
            ),
        );
        foreach ($texts as $caseName => $spec) {
            if (!isset($this->caseNames[$caseName])) {
                throw new LogicException(
                    message: "{$names} declares what '{$caseName}' takes, which is no text of it.",
                );
            }
        }
        $this->texts = $texts;
        $helpIsDescriptionNames = [];
        foreach ($helpIsDescription as $field) {
            $heldByThisMap =
                $field instanceof $names
                && isset($this->caseNames[$field->name]);
            if (!$heldByThisMap) {
                throw new LogicException(
                    message: "{$names} marks '{$field->name}' HelpIsDescription, which is no text of it.",
                );
            }
            $helpIsDescriptionNames[$field->name] = true;
        }
        $everyNameHasADescription = in_array(
            needle: LocalizedStringPart::DESCRIPTION,
            haystack: $parts,
            strict: true,
        );
        if ($helpIsDescriptionNames !== [] && !$everyNameHasADescription) {
            throw new LogicException(
                message: "{$names} marks fields HelpIsDescription, so every name must have a description.",
            );
        }
        $this->helpIsDescriptionNames = $helpIsDescriptionNames;
        $this->plain = new LocalizedStringSpec();
    }

    /**
     * Builds a map definition from the attributes on `$names`: owner
     * (`LocalizedStringOwner`), parts (`LocalizedStringParts` or kind defaults:
     * description for field enums, plain text for `<Map>LocalizedString` enums,
     * label for all others), and per-case attributes (`Placeholders`, `Counted`,
     * `Localized`, `HelpIsDescription`).
     *
     * @param class-string<LocalizedString> $names
     */
    public static function declaredBy(string $names): self
    {
        $enum = new ReflectionEnum(objectOrClass: $names);
        $owners = $enum->getAttributes(
            name: LocalizedStringOwner::class,
            flags: ReflectionAttribute::IS_INSTANCEOF,
        );
        if (count(value: $owners) !== 1) {
            throw new LogicException(
                message: "{$names} names texts, so it must declare its owner once, by one attribute that is a "
                    . LocalizedStringOwner::class
                    . '.',
            );
        }
        $declaredParts = $enum->getAttributes(
            name: LocalizedStringParts::class,
            flags: ReflectionAttribute::IS_INSTANCEOF,
        );
        if (count(value: $declaredParts) > 1) {
            throw new LogicException(
                message: "{$names} declares its parts more than once.",
            );
        }
        $shortName = $enum->getShortName();
        $ownTexts = str_ends_with(
            haystack: $shortName,
            needle: self::ENUM_SUFFIX,
        );
        if ($declaredParts !== []) {
            $declared = $declaredParts[0]->newInstance();
            $parts = $declared->parts;
            $optionalParts = $declared->optional;
        } else {
            $parts = match (true) {
                $enum->implementsInterface(interface: Field::class) => [
                    LocalizedStringPart::DESCRIPTION,
                ],
                $ownTexts => [LocalizedStringPart::TEXT],
                default => [LocalizedStringPart::LABEL],
            };
            $optionalParts = [];
        }
        $texts = [];
        $localized = [];
        $helpIsDescription = [];
        foreach ($enum->getCases() as $case) {
            $placeholders = $case->getAttributes(name: Placeholders::class);
            $counted = $case->getAttributes(name: Counted::class) !== [];
            if ($placeholders !== [] || $counted) {
                $texts[$case->name] = new LocalizedStringSpec(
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
            owner: $owners[0]->newInstance()->owner,
            name: $ownTexts
                ? substr(
                    string: $shortName,
                    offset: 0,
                    length: -strlen(string: self::ENUM_SUFFIX),
                ) : $shortName,
            names: $names,
            parts: $parts,
            optionalParts: $optionalParts,
            texts: $texts,
            cases: $localized === [] ? null : $localized,
            helpIsDescription: $helpIsDescription,
        );
    }

    /** Returns the placeholder/plural spec for `$caseName`. */
    public function spec(string $caseName): LocalizedStringSpec
    {
        return $this->texts[$caseName] ?? $this->plain;
    }

    /** Returns true if this map allows `$part`. */
    public function hasPart(LocalizedStringPart $part): bool
    {
        return in_array(needle: $part, haystack: $this->parts, strict: true);
    }

    /** Returns true if `$part` is optional (requires English text to be active). */
    public function optional(LocalizedStringPart $part): bool
    {
        return in_array(
            needle: $part,
            haystack: $this->optionalParts,
            strict: true,
        );
    }

    /** Returns true if `$caseName`'s description serves as its help text. */
    public function helpIsDescription(string $caseName): bool
    {
        return isset($this->helpIsDescriptionNames[$caseName]);
    }

    /**
     * Returns the parts supported by `$caseName` in translation-tool display
     * order, omitting `HELP` when `HelpIsDescription` is set.
     *
     * @return list<LocalizedStringPart>
     */
    public function partsOf(string $caseName): array
    {
        if (!$this->helpIsDescription(caseName: $caseName)) {
            return $this->parts;
        }
        $parts = [];
        foreach ($this->parts as $part) {
            if ($part !== LocalizedStringPart::HELP) {
                $parts[] = $part;
            }
        }
        return $parts;
    }
}
