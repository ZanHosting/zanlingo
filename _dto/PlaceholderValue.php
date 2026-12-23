<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

use ZanHosting\ZanLingo\_interface\LocalizedString;
use ZanHosting\ZanLingo\_interface\PlaceholderName;

/**
 * Holds a single value for a localized string placeholder: an integer formatted
 * for the reader's locale (`Language::formatInteger()`), a literal value left
 * unformatted (`Verbatim`, such as a name or ID), a nested localized string, or
 * a date, timestamp, or duration formatted in the same language.
 */
final readonly class PlaceholderValue
{
    public function __construct(
        public PlaceholderName $placeholder,
        public int|Verbatim|LocalizedString|LocalizedText|LocalizedSentences|ReadableDate|ReadableTime|ReadableDuration|ReadableMoney|ReadableBytes $value,
    ) {}
}
