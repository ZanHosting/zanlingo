<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_attribute;

use Attribute;

/**
 * A field whose help, under it on every form, is its description, so it
 * has no help of its own. Its enum's names must all have a description.
 */
#[Attribute(Attribute::TARGET_CLASS_CONSTANT)]
final readonly class HelpIsDescription {}
