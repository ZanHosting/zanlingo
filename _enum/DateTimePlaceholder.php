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
 * Placeholders accepted by ZanLingo's built-in date and time strings (and
 * reusable by application strings): date parts, time parts, and a formatted date.
 */
enum DateTimePlaceholder: string implements PlaceholderName
{
    /** Day of the month, in the reader's digits. */
    case DAY = 'day';
    /** Month name in the reader's language and calendar. */
    case MONTH_NAME = 'month_name';
    /** Month number (1 to 12) for languages that display numeric months. */
    case MONTH_NUMBER = 'month_number';
    /** Year in the reader's calendar and digits, or a fixed format such as 2026. */
    case YEAR = 'year';
    /** Hour (00 to 23), in the reader's digits. */
    case HOUR = 'hour';
    /** Minute (00 to 59), in the reader's digits. */
    case MINUTE = 'minute';
    /** Formatted date, standalone or inside a timestamp (or fixed format such as 11/05/2026). */
    case DATE = 'date';

    /**
     * Binds `$value` to this placeholder: a locale-formatted integer, a verbatim
     * value, or a localized string, date, timestamp, or duration.
     */
    public function holding(
        int|Verbatim|LocalizedString|LocalizedText|LocalizedSentences|ReadableDate|ReadableTime|ReadableDuration|ReadableMoney|ReadableBytes $value,
    ): PlaceholderValue {
        return new PlaceholderValue(placeholder: $this, value: $value);
    }
}
