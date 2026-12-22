<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_interface;

/**
 * The attribute that says whose texts an enum names, the first of their
 * scopes: every text enum carries exactly one. ZanLingo gives packages
 * theirs (PackageTexts); an application that uses ZanLingo declares its
 * own, such as one per site.
 */
interface LocalizedStringOwner
{
    /** The owner: a key the application gives, or a package's (LocalizedStringMap::packageOwner()). */
    public string $owner { get; }
}
