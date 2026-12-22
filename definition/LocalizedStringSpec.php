<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\definition;

use ZanHosting\ZanLingo\_interface\PlaceholderName;

/**
 * What one text takes, as its map declares it: the values code hands it,
 * each in its bracket, and whether it has a count, which fills `{count}`
 * and gives it a row per plural form. Its words are written knowing
 * exactly these, and saving refuses a bracket the text doesn't take. A
 * text a map doesn't declare takes nothing.
 */
final readonly class LocalizedStringSpec
{
    /** @param list<PlaceholderName> $placeholders */
    public function __construct(
        public bool $counted = false,
        public array $placeholders = [],
    ) {}
}
