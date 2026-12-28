<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_enum;

/**
 * Identifies which text kind of an entry a row stores (the fourth scope after
 * site or package name, enum definition, and case name): plain text, label, help, or description. Each
 * kind has its own placeholders, plural forms, and translation audit. Stored
 * as a small integer.
 * Kinds can be added in any version, so a `match` on them needs a default.
 */
enum LocalizedStringKind: int
{
    /** Plain UI text, from an enum that only holds texts. */
    case TEXT = 1;
    /** Short display name, such as a field or enum case label. */
    case LABEL = 2;
    /**
     * Optional helper line shown beneath a form field once its English text exists.
     */
    case HELP = 3;
    /**
     * API-reference description of a field, operation, or tag. Every field has
     * one, and a field may reuse its description as form help.
     */
    case DESCRIPTION = 4;
}
