<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\texts\_enum;

use ZanHosting\ZanLingo\_attribute\PackageTexts;
use ZanHosting\ZanLingo\_attribute\Placeholders;
use ZanHosting\ZanLingo\_enum\DateTimePlaceholder;
use ZanHosting\ZanLingo\_interface\LocalizedString;
use ZanHosting\ZanLingo\ZanLingo;

/**
 * Date and time templates for every language, including component order and
 * month names. Month numbers follow the reader's calendar (for example, month
 * 1 is Farvardin in Persian and Jan in English).
 */
#[PackageTexts(ZanLingo::class)]
enum DateLocalizedString implements LocalizedString
{
    /** Date formatted from `{day}`, `{month_name}` or `{month_number}`, and `{year}` ("Nov 15, 2025"). */
    #[Placeholders(
        DateTimePlaceholder::DAY,
        DateTimePlaceholder::MONTH_NAME,
        DateTimePlaceholder::MONTH_NUMBER,
        DateTimePlaceholder::YEAR,
    )]
    case READABLE_DATE;
    /** Timestamp formatted to the minute from `{date}`, `{hour}`, and `{minute}` in UTC ("Nov 15, 2025, 16:29 UTC"). */
    #[Placeholders(DateTimePlaceholder::DATE, DateTimePlaceholder::HOUR, DateTimePlaceholder::MINUTE)]
    case READABLE_TIME;
    case MONTH_1;
    case MONTH_2;
    case MONTH_3;
    case MONTH_4;
    case MONTH_5;
    case MONTH_6;
    case MONTH_7;
    case MONTH_8;
    case MONTH_9;
    case MONTH_10;
    case MONTH_11;
    case MONTH_12;

    /**
     * The month's case.
     *
     * @param int<1, 12> $month
     */
    public static function month(int $month): self
    {
        return match ($month) {
            1 => self::MONTH_1,
            2 => self::MONTH_2,
            3 => self::MONTH_3,
            4 => self::MONTH_4,
            5 => self::MONTH_5,
            6 => self::MONTH_6,
            7 => self::MONTH_7,
            8 => self::MONTH_8,
            9 => self::MONTH_9,
            10 => self::MONTH_10,
            11 => self::MONTH_11,
            12 => self::MONTH_12,
        };
    }
}
