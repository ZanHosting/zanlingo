<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

use ZanHosting\ZanLingo\_interface\LocalizedString;
use ZanHosting\ZanLingo\_interface\PlaceholderName;

/**
 * One value for a localized string's bracket: a quantity, written the
 * reader's way (Language::formatInteger()); a value shown as it is, such
 * as a name or an id that must not be grouped (Verbatim); words of our
 * own, a text written in the same language as the sentence around it; or
 * a date, a moment or a duration, also written in the sentence's language.
 */
final readonly class PlaceholderValue
{
    public function __construct(
        public PlaceholderName $placeholder,
        public int|Verbatim|LocalizedString|LocalizedText|LocalizedSentences|ReadableDate|ReadableTime|ReadableDuration|ReadableMoney|ReadableBytes $value,
    ) {}
}
