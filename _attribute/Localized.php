<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_attribute;

use Attribute;

/**
 * Marks an enum case as a localized string when the enum also contains cases
 * without UI text (such as a table's Column enum). If any case has this
 * attribute, only marked cases are treated as texts.
 */
#[Attribute(Attribute::TARGET_CLASS_CONSTANT)]
final readonly class Localized {}
