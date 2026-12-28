<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

use ZanHosting\ZanLingo\_enum\LocalizedStringKind;
use ZanHosting\ZanLingo\_interface\LocalizedString;

/**
 * References a localized string along with its count, placeholder values, or a
 * secondary kind (such as a field's help text). Strings without parameters can
 * be passed directly as their `LocalizedString` enum case.
 */
final readonly class LocalizedText
{
    /** @param list<PlaceholderValue> $values */
    public function __construct(
        public LocalizedString $text,
        public ?int $count = null,
        public array $values = [],
        public ?LocalizedStringKind $kind = null,
    ) {}
}
