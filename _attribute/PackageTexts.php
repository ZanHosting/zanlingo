<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_attribute;

use Attribute;
use ZanHosting\ZanLingo\_interface\LocalizedStringOwner;
use ZanHosting\ZanLingo\_interface\LocalizedStringPackage;

/**
 * Associates a text enum with a package that ships its own translations; the
 * enum's owner is taken from `LocalizedStringPackage::owner()`.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class PackageTexts implements LocalizedStringOwner
{
    public string $owner;

    /** @param class-string<LocalizedStringPackage> $package */
    public function __construct(string $package)
    {
        $this->owner = $package::owner();
    }
}
