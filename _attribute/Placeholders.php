<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_attribute;

use Attribute;
use ZanHosting\ZanLingo\_interface\PlaceholderName;
use function array_values;

/**
 * The values a text takes, each in its bracket, in the order a translation tool
 * lists them: its words are written knowing exactly these, and saving
 * refuses a bracket the text doesn't take. A text without it takes none.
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
