<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_attribute;

use Attribute;
use ZanHosting\ZanLingo\_enum\LocalizedStringPart;
use ZanHosting\ZanLingo\_interface\LocalizedStringParts;

/**
 * The parts of the fields a form draws: each has a label and a
 * description, and its own help under it once that help's English is
 * written (or its description as its help, HelpIsDescription).
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class FormFields implements LocalizedStringParts
{
    /** @var list<LocalizedStringPart> */
    public array $parts;

    /** @var list<LocalizedStringPart> */
    public array $optional;

    public function __construct()
    {
        $this->parts = [
            LocalizedStringPart::LABEL,
            LocalizedStringPart::DESCRIPTION,
        ];
        $this->optional = [LocalizedStringPart::HELP];
    }
}
