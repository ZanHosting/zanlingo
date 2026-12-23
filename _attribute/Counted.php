<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_attribute;

use Attribute;

/**
 * Marks a text as counted: the count fills `{count}` and selects the plural
 * form, so translations provide one row per plural category in their language.
 */
#[Attribute(Attribute::TARGET_CLASS_CONSTANT)]
final readonly class Counted {}
