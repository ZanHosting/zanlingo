<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_interface;

use ZanHosting\ZanLingo\_dto\LocalizedStringFolder;

/**
 * A package that ships texts of its own: the class that names its owner
 * and its folder, which its text enums name in their PackageTexts.
 */
interface LocalizedStringPackage
{
    /** The owner of the package's texts (LocalizedStringMap::packageOwner()). */
    public static function owner(): string;

    /** Where the package's text enums and its words files are, for a catalog and a file store. */
    public static function mapFolder(): LocalizedStringFolder;
}
