<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_attribute;

use Attribute;
use ZanHosting\ZanLingo\_interface\LocalizedStringPackage;
use ZanHosting\ZanLingo\_interface\LocalizedStringSiteOrPackage;

/**
 * Associates a text enum with a package that ships its own translations; the
 * enum's site or package name is taken from `LocalizedStringPackage::siteOrPackageName()`.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class PackageTexts implements LocalizedStringSiteOrPackage
{
    public string $siteOrPackageName;

    /** @param class-string<LocalizedStringPackage> $package */
    public function __construct(string $package)
    {
        $this->siteOrPackageName = $package::siteOrPackageName();
    }
}
