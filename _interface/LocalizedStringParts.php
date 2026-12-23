<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_interface;

use ZanHosting\ZanLingo\_enum\LocalizedStringPart;

/**
 * Attribute overriding the default parts of a text enum (`LocalizedStringMap::declaredBy()`).
 * At most one may be applied per enum: either an explicit list (`Parts`) or a
 * named preset (`FormFields`).
 */
interface LocalizedStringParts
{
    /** @var list<LocalizedStringPart> Required parts present on every entry. */
    public array $parts { get; }

    /** @var list<LocalizedStringPart> Optional parts included only once their English text exists. */
    public array $optional { get; }
}
