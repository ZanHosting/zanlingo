<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_interface;

/**
 * Attribute declaring the site or package name (first scope) of a text enum. Every text enum
 * must carry exactly one. Packages use `PackageTexts`; host applications define
 * their own (such as one per site).
 */
interface LocalizedStringSiteOrPackage
{
    /** Returns the site or package name: an application key or a package name (`LocalizedStringEnumDefinition::packageName()`). */
    public string $siteOrPackageName { get; }
}
