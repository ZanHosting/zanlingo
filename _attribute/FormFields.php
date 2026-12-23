<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_attribute;

use Attribute;
use ZanHosting\ZanLingo\_enum\LocalizedStringPart;
use ZanHosting\ZanLingo\_interface\LocalizedStringParts;

/**
 * Declares standard form-field parts: every field has a label and description,
 * plus an optional help line shown once its English text exists (or uses its
 * description as help when marked `HelpIsDescription`).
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
