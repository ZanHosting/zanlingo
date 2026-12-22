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
 * A set of texts read together: whose texts they are (their owner), the
 * enum naming them, the parts each name has and what each text takes.
 * A store holds their words. The enum declares it, by attributes
 * (declaredBy()), and the map's name is the enum's short name without a
 * `LocalizedString` suffix (`SignIn` for SignInLocalizedString,
 * `IssuanceLineField` for IssuanceLineField). Built once, when the worker
 * starts, by LocalizedStringCatalog.
 * An enum that names more than it holds texts for, such as a table's
 * Column enum, of which forms draw a few columns, marks the cases it
 * holds (Localized); every other case of the enum is no text.
 * Every name has each of `parts`; it has one of `optionalParts` once
 * that part's English is written. A field's help is one of three: its
 * description, for a field marked HelpIsDescription; else its own help,
 * once that has English; else none.
 */
final readonly class LocalizedStringMap
{
    /** A package's owner, as a regular expression: its vendor's name, a dot, then its own (`zanhosting.zanlingo`), as packageOwner() makes it. */
    public const string PACKAGE_OWNER_PATTERN = '[a-z][a-z0-9]*\\.[a-z][a-z0-9]*';

    /** What an enum of its own texts is named with, which its map's name leaves off. */
    private const string ENUM_SUFFIX = 'LocalizedString';

    /**
     * Whose texts these are, the first of their scopes: a key the map's
     * user gives it, such as a site's name, or a package's with its
     * vendor (`example.package`).
     */
    public string $owner;

    /** The map's name, its texts' second scope (`SignIn`). */
    public string $name;

    /** @var class-string<LocalizedString> The enum whose cases are this map's names. */
    public string $names;

    /**
     * @var list<LocalizedStringPart> The parts a name may have, in the
     *     order a translation tool shows them: those every name has, then the
     *     optional ones.
     */
    public array $parts;

    /** @var list<LocalizedStringPart> The parts a name has only once their English is written. */
    public array $optionalParts;

    /** @var array<string, LocalizedStringSpec> What each text takes, by case name; a text left out takes nothing. */
    public array $texts;

    /** @var array<string, int> Every case name that is a text: the enum's, or the cases it marks Localized. */
    public array $caseNames;

    /** @var array<string, true> The case names whose help is their description, as keys. */
    private array $helpIsDescriptionNames;

    /** What a text this map does not declare takes: nothing. */
    private LocalizedStringSpec $plain;

    /**
     * The owner of a package's texts: its vendor's name, a dot, then its
     * own (`zanhosting.zanlingo`). Two packages of two vendors may share a
     * name, and a package may share an application's site name, so the
     * vendor keeps their texts apart.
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
     * The map the text enum `$names` declares by its attributes: its owner
     * (one LocalizedStringOwner); its parts (a LocalizedStringParts, or
     * else its kind's: a description for a field enum, which describes a
     * DTO's fields; a plain text for an enum of its own texts, named
     * `<Map>LocalizedString`; and a label for any other enum, whose cases
     * are things a page names); and on its cases what each text takes
     * (Placeholders, Counted), which cases are texts (Localized) and whose
     * help is their description (HelpIsDescription).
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

    /** What the text `$caseName` takes. */
    public function spec(string $caseName): LocalizedStringSpec
    {
        return $this->texts[$caseName] ?? $this->plain;
    }

    /** Whether a name of this map may have `$part`. */
    public function hasPart(LocalizedStringPart $part): bool
    {
        return in_array(needle: $part, haystack: $this->parts, strict: true);
    }

    /** Whether a name has `$part` only once its English is written. */
    public function optional(LocalizedStringPart $part): bool
    {
        return in_array(
            needle: $part,
            haystack: $this->optionalParts,
            strict: true,
        );
    }

    /** Whether the field `$caseName`'s help is its description. */
    public function helpIsDescription(string $caseName): bool
    {
        return isset($this->helpIsDescriptionNames[$caseName]);
    }

    /**
     * The parts the name `$caseName` may have, in the order a translation tool
     * shows them: every part this map lists, but help where the help is
     * the description.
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
