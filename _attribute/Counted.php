<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_attribute;

use Attribute;

/**
 * A text with a count: the count fills `{count}` and picks the text's
 * plural form, so it has a row per form its language has.
 */
#[Attribute(Attribute::TARGET_CLASS_CONSTANT)]
final readonly class Counted {}
