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
 * The brackets ZanLingo's own texts for quantities take: an amount of
 * money and its currency, and a size.
 */
enum QuantityPlaceholder: string implements PlaceholderName
{
    /** An amount of money, in the reader's digits, grouping and decimal mark. */
    case AMOUNT = 'amount';
    /** A currency's ISO 4217 code, such as USD. */
    case CURRENCY = 'currency';
    /** A size's number, in the reader's digits and decimal mark. */
    case SIZE = 'size';

    /**
     * This bracket holding `$value`: a quantity, written the reader's way;
     * a value shown as it is (Verbatim); or a text, a date, a moment, a
     * duration, an amount of money or a size, written in the same language
     * as the sentence around it.
     */
    public function holding(
        int|Verbatim|LocalizedString|LocalizedText|LocalizedSentences|ReadableDate|ReadableTime|ReadableDuration|ReadableMoney|ReadableBytes $value,
    ): PlaceholderValue {
        return new PlaceholderValue(placeholder: $this, value: $value);
    }
}
