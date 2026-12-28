<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\texts\_enum;

use ZanHosting\ZanLingo\_attribute\PackageTexts;
use ZanHosting\ZanLingo\_attribute\Placeholders;
use ZanHosting\ZanLingo\_enum\QuantityPlaceholder;
use ZanHosting\ZanLingo\_interface\LocalizedString;
use ZanHosting\ZanLingo\ZanLingo;

/** Format strings for binary byte sizes (`ZanLingo::readableBytes()`), each containing `{size}`. */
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
