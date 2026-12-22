<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

use ZanHosting\ZanLingo\_enum\LocalizedStringPart;
use ZanHosting\ZanLingo\_interface\LocalizedString;

/**
 * A text with its count or values, written in the reader's language where
 * it is used, or a part of a name other than what it is called: a field's
 * help. A text that takes nothing is named by its case alone (a
 * LocalizedString) wherever words are taken, and is written as what the
 * case is called (its map's first part).
 */
final readonly class LocalizedText
{
    /** @param list<PlaceholderValue> $values */
    public function __construct(
        public LocalizedString $text,
        public ?int $count = null,
        public array $values = [],
        public ?LocalizedStringPart $part = null,
    ) {}
}
