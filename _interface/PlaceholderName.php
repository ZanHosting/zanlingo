<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_interface;

use BackedEnum;

/**
 * Names a placeholder allowed in a localized string (for example,
 * `{solar_system_name}`). Implemented by string-backed enums whose values match
 * the placeholder names inside braces.
 */
interface PlaceholderName extends BackedEnum {}
