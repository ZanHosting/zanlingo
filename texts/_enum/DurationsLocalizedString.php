<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\texts\_enum;

use ZanHosting\ZanLingo\_attribute\Counted;
use ZanHosting\ZanLingo\_attribute\PackageTexts;
use ZanHosting\ZanLingo\_interface\LocalizedString;
use ZanHosting\ZanLingo\ZanLingo;

/** Relative duration templates using the largest whole unit ("3 days"). */
#[PackageTexts(ZanLingo::class)]
enum DurationsLocalizedString implements LocalizedString
{
    /** Duration under one second ago. */
    case JUST_NOW;
    #[Counted]
    case YEARS;
    #[Counted]
    case MONTHS;
    #[Counted]
    case DAYS;
    #[Counted]
    case HOURS;
    #[Counted]
    case MINUTES;
    #[Counted]
    case SECONDS;
}
