<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\texts\_enum;

use ZanHosting\ZanLingo\_attribute\PackageTexts;
use ZanHosting\ZanLingo\_attribute\Placeholders;
use ZanHosting\ZanLingo\_enum\QuantityPlaceholder;
use ZanHosting\ZanLingo\_interface\LocalizedString;
use ZanHosting\ZanLingo\ZanLingo;

/** Format template for monetary amounts (`ZanLingo::readableMoney()`). */
#[PackageTexts(ZanLingo::class)]
enum MoneyLocalizedString implements LocalizedString
{
    /** Amount followed by its ISO 4217 currency code: "{amount} {currency}". */
    #[Placeholders(QuantityPlaceholder::AMOUNT, QuantityPlaceholder::CURRENCY)]
    case READABLE_MONEY;
}
