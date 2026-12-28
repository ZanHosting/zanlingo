<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_interface;

use ZanHosting\ZanLingo\_dto\LocalizedStringFolder;

/**
 * Implemented by a package that ships its own translations, providing the site or package name
 * identifier and folder referenced by its `PackageTexts` attributes.
 */
interface LocalizedStringPackage
{
    /** Returns the package name for the package's texts (`LocalizedStringEnumDefinition::packageName()`). */
    public static function siteOrPackageName(): string;

    /** Returns the folder descriptor for the package's text enums and words files. */
    public static function textsFolder(): LocalizedStringFolder;
}
