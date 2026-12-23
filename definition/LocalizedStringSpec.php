<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\definition;

use ZanHosting\ZanLingo\_interface\PlaceholderName;

/**
 * Declares what parameters a localized string accepts: allowed placeholders and
 * whether it takes a count (which fills `{count}` and selects plural forms).
 * Saving rejects any placeholder not declared here.
 */
final readonly class LocalizedStringSpec
{
    /** @param list<PlaceholderName> $placeholders */
    public function __construct(
        public bool $counted = false,
        public array $placeholders = [],
    ) {}
}
