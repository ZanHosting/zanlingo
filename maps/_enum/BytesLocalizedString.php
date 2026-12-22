<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\maps\_enum;

use ZanHosting\ZanLingo\_attribute\PackageTexts;
use ZanHosting\ZanLingo\_attribute\Placeholders;
use ZanHosting\ZanLingo\_enum\QuantityPlaceholder;
use ZanHosting\ZanLingo\_interface\LocalizedString;
use ZanHosting\ZanLingo\ZanLingo;

/** How every site writes a size, in binary units (ZanLingo::readableBytes()), each with its {size}. */
#[PackageTexts(ZanLingo::class)]
enum BytesLocalizedString implements LocalizedString
{
    #[Placeholders(QuantityPlaceholder::SIZE)]
    case BYTES;
    #[Placeholders(QuantityPlaceholder::SIZE)]
    case KIBIBYTES;
    #[Placeholders(QuantityPlaceholder::SIZE)]
    case MEBIBYTES;
    #[Placeholders(QuantityPlaceholder::SIZE)]
    case GIBIBYTES;
    #[Placeholders(QuantityPlaceholder::SIZE)]
    case TEBIBYTES;
    #[Placeholders(QuantityPlaceholder::SIZE)]
    case PEBIBYTES;
}
