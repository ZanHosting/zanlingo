<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_interface;

use UnitEnum;

/**
 * Identifies a user-facing localized string. Each case of an implementing enum
 * represents one string, and its attributes declare the owner, parts, and
 * placeholders (`LocalizedStringMap::declaredBy()`). Code references enum cases
 * rather than literal words. A missing translation falls back to English, and a
 * text with no English falls back to its case name.
 */
interface LocalizedString extends UnitEnum {}
