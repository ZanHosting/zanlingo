<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_attribute;

use Attribute;
use ZanHosting\ZanLingo\_enum\LocalizedStringPart;
use ZanHosting\ZanLingo\_interface\LocalizedStringParts;

/**
 * Overrides the default parts for a text enum (`LocalizedStringMap::declaredBy()`):
 * required parts first (in translation-tool display order), followed by optional
 * parts that appear only once their English text exists.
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
