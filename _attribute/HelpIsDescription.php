<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_attribute;

use Attribute;

/**
 * Marks a field whose description also serves as its help text on forms, so it
 * has no separate help entry. Every field in the enum must have a description.
 */
#[Attribute(Attribute::TARGET_CLASS_CONSTANT)]
final readonly class HelpIsDescription {}
