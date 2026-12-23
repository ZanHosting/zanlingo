<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

use ZanHosting\ZanLingo\_interface\LocalizedString;

/**
 * Multiple localized sentences rendered inside a single placeholder and joined
 * using the reader's language separator (`Language::sentenceSeparator()`), such
 * as a password warning followed by suggestions.
 */
final readonly class LocalizedSentences
{
    /** @param list<LocalizedString|LocalizedText> $sentences */
    public function __construct(public array $sentences) {}
}
