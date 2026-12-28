<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_attribute;

use Attribute;
use ZanHosting\ZanLingo\_enum\LocalizedStringKind;
use ZanHosting\ZanLingo\_interface\LocalizedStringKinds;

/**
 * Overrides the default kinds for a text enum (`LocalizedStringEnumDefinition::declaredBy()`):
 * required kinds first (in translation-tool display order), followed by optional
 * kinds that appear only once their English text exists.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Kinds implements LocalizedStringKinds
{
    /**
     * @param list<LocalizedStringKind> $kinds
     * @param list<LocalizedStringKind> $optionalKinds
     */
    public function __construct(
        public array $kinds,
        public array $optionalKinds = [],
    ) {}
}
