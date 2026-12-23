<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_interface;

/**
 * Attribute declaring the owner (first scope) of a text enum. Every text enum
 * must carry exactly one. Packages use `PackageTexts`; host applications define
 * their own (such as one per site).
 */
interface LocalizedStringOwner
{
    /** Returns the owner key—either an application key or a package owner (`LocalizedStringMap::packageOwner()`). */
    public string $owner { get; }
}
