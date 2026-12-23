<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_enum;

use ZanHosting\ZanLingo\_dto\LocalizedSentences;
use ZanHosting\ZanLingo\_dto\LocalizedText;
use ZanHosting\ZanLingo\_dto\PlaceholderValue;
use ZanHosting\ZanLingo\_dto\ReadableBytes;
use ZanHosting\ZanLingo\_dto\ReadableDate;
use ZanHosting\ZanLingo\_dto\ReadableDuration;
use ZanHosting\ZanLingo\_dto\ReadableMoney;
use ZanHosting\ZanLingo\_dto\ReadableTime;
use ZanHosting\ZanLingo\_dto\Verbatim;
use ZanHosting\ZanLingo\_interface\LocalizedString;
use ZanHosting\ZanLingo\_interface\PlaceholderName;

/**
 * Placeholders accepted by ZanLingo's built-in money and size strings.
 */
enum QuantityPlaceholder: string implements PlaceholderName
{
    /** Monetary amount formatted with the reader's digits, grouping, and decimal mark. */
    case AMOUNT = 'amount';
    /** ISO 4217 currency code, such as USD. */
    case CURRENCY = 'currency';
    /** Numeric size formatted with the reader's digits and decimal mark. */
    case SIZE = 'size';

    /**
     * Binds `$value` to this placeholder: a locale-formatted integer, a verbatim
     * value, or a localized string, date, timestamp, duration, money, or size.
     */
    public function holding(
        int|Verbatim|LocalizedString|LocalizedText|LocalizedSentences|ReadableDate|ReadableTime|ReadableDuration|ReadableMoney|ReadableBytes $value,
    ): PlaceholderValue {
        return new PlaceholderValue(placeholder: $this, value: $value);
    }
}
