<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_attribute;

use Attribute;
use ZanHosting\ZanLingo\_interface\PlaceholderName;
use function array_values;

/**
 * Declares the allowed placeholders for a text, in the order a translation tool
 * lists them. Saving rejects any placeholder not listed here. Strings without
 * this attribute accept no placeholders.
 */
#[Attribute(Attribute::TARGET_CLASS_CONSTANT)]
final readonly class Placeholders
{
    /** @var list<PlaceholderName> */
    public array $placeholders;

    public function __construct(PlaceholderName ...$placeholders)
    {
        $this->placeholders = array_values(array: $placeholders);
    }
}
