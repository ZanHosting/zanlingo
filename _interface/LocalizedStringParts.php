<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_interface;

use ZanHosting\ZanLingo\_enum\LocalizedStringPart;

/**
 * The attribute that gives a text enum's names other parts than its kind
 * has by default (LocalizedStringMap::declaredBy()): at most one on an
 * enum, a list of its own (Parts) or a common shape by name (FormFields).
 */
interface LocalizedStringParts
{
    /** @var list<LocalizedStringPart> The parts every name has. */
    public array $parts { get; }

    /** @var list<LocalizedStringPart> The parts a name has only once their English is written. */
    public array $optional { get; }
}
