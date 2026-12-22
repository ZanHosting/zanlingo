<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_attribute;

use Attribute;
use ZanHosting\ZanLingo\_enum\LocalizedStringPart;
use ZanHosting\ZanLingo\_interface\LocalizedStringParts;

/**
 * The parts a text enum's names have, where they are not those its kind
 * has by default (LocalizedStringMap::declaredBy()): those every name
 * has, in the order a translation tool shows them, then those a name has only
 * once their English is written, such as an operation's description
 * beside its summary.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Parts implements LocalizedStringParts
{
    /**
     * @param list<LocalizedStringPart> $parts
     * @param list<LocalizedStringPart> $optional
     */
    public function __construct(
        public array $parts,
        public array $optional = [],
    ) {}
}
