<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\maps\_enum;

use ZanHosting\ZanLingo\_attribute\PackageTexts;
use ZanHosting\ZanLingo\_attribute\Placeholders;
use ZanHosting\ZanLingo\_enum\QuantityPlaceholder;
use ZanHosting\ZanLingo\_interface\LocalizedString;
use ZanHosting\ZanLingo\ZanLingo;

/** How every site writes an amount of money (ZanLingo::readableMoney()). */
#[PackageTexts(ZanLingo::class)]
enum MoneyLocalizedString implements LocalizedString
{
    /** An amount, then its currency's code: "{amount} {currency}". */
    #[Placeholders(QuantityPlaceholder::AMOUNT, QuantityPlaceholder::CURRENCY)]
    case READABLE_MONEY;
}
