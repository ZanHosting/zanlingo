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
 * The brackets ZanLingo's own date and time texts take, which an
 * application's texts may take too: a date's parts, a time's, and a day
 * written whole.
 */
enum DateTimePlaceholder: string implements PlaceholderName
{
    /** A date's day of the month, in the reader's digits. */
    case DAY = 'day';
    /** A date's month, by its name in the reader's language and calendar. */
    case MONTH_NAME = 'month_name';
    /** A date's month as a number (1 to 12), for languages that write it so. */
    case MONTH_NUMBER = 'month_number';
    /** A date's year: in the reader's calendar and digits, or as a page that writes its dates one fixed way prints it, such as 2026. */
    case YEAR = 'year';
    /** A time's hour (00 to 23), in the reader's digits. */
    case HOUR = 'hour';
    /** A time's minute (00 to 59), in the reader's digits. */
    case MINUTE = 'minute';
    /** A day: written by the reader's date text, alone or inside a time's text, or as a page that writes its dates one fixed way prints it, such as 11/05/2026. */
    case DATE = 'date';

    /**
     * This bracket holding `$value`: a quantity, written the reader's way;
     * a value shown as it is (Verbatim); or a text, a date, a moment or a
     * duration, written in the same language as the sentence around it.
     */
    public function holding(
        int|Verbatim|LocalizedString|LocalizedText|LocalizedSentences|ReadableDate|ReadableTime|ReadableDuration|ReadableMoney|ReadableBytes $value,
    ): PlaceholderValue {
        return new PlaceholderValue(placeholder: $this, value: $value);
    }
}
