<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_interface;

use ZanHosting\ZanLingo\_enum\LocalizedStringKind;

/**
 * Attribute overriding the default kinds of a text enum (`LocalizedStringEnumDefinition::declaredBy()`).
 * At most one may be applied per enum: either an explicit list (`Kinds`) or a
 * named preset (`FormFields`).
 */
interface LocalizedStringKinds
{
    /** @var list<LocalizedStringKind> Required kinds present on every entry. */
    public array $kinds { get; }

    /** @var list<LocalizedStringKind> Optional kinds included only once their English text exists. */
    public array $optionalKinds { get; }
}
