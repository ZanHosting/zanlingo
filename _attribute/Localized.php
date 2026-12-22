<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_attribute;

use Attribute;

/**
 * A case that is a text, in an enum that names more than it has texts
 * for, such as a table's Column enum, of which forms draw a few columns.
 * Once one case of an enum carries it, only the cases that carry it are
 * texts; an enum whose every case is a text carries none.
 */
#[Attribute(Attribute::TARGET_CLASS_CONSTANT)]
final readonly class Localized {}
