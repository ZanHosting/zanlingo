<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_interface;

use ZanHosting\ZanLingo\_dto\LocalizedStringFolder;

/**
 * Implemented by a package that ships its own translations, providing the owner
 * identifier and folder referenced by its `PackageTexts` attributes.
 */
interface LocalizedStringPackage
{
    /** Returns the owner identifier for the package's texts (`LocalizedStringMap::packageOwner()`). */
    public static function owner(): string;

    /** Returns the folder descriptor for the package's text enums and words files. */
    public static function mapFolder(): LocalizedStringFolder;
}
