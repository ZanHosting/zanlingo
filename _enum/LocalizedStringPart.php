<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_enum;

/**
 * Identifies which text part of an entry a row stores (the fourth scope after
 * owner, map, and case name): plain text, label, help, or description. Each
 * part has its own placeholders, plural forms, and translation audit. Stored
 * as a small integer.
 */
enum LocalizedStringPart: int
{
    /** Plain UI text from a standalone string map. */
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
