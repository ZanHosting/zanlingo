<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_attribute;

use Attribute;
use ZanHosting\ZanLingo\_enum\LocalizedStringKind;
use ZanHosting\ZanLingo\_interface\LocalizedStringKinds;

/**
 * Declares standard form-field kinds: every field has a label and description,
 * plus an optional help line shown once its English text exists (or uses its
 * description as help when marked `HelpIsDescription`).
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class FormFields implements LocalizedStringKinds
{
    /** @var list<LocalizedStringKind> */
    public array $kinds;

    /** @var list<LocalizedStringKind> */
    public array $optionalKinds;

    public function __construct()
    {
        $this->kinds = [
            LocalizedStringKind::LABEL,
            LocalizedStringKind::DESCRIPTION,
        ];
        $this->optionalKinds = [LocalizedStringKind::HELP];
    }
}
