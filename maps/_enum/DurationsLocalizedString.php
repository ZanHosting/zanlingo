<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\maps\_enum;

use ZanHosting\ZanLingo\_attribute\Counted;
use ZanHosting\ZanLingo\_attribute\PackageTexts;
use ZanHosting\ZanLingo\_interface\LocalizedString;
use ZanHosting\ZanLingo\ZanLingo;

/** How long ago something happened, in its largest whole unit ("3 days"). */
#[PackageTexts(ZanLingo::class)]
enum DurationsLocalizedString implements LocalizedString
{
    /** Under a second ago. */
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
