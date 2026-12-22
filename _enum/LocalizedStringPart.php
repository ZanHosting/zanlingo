<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_enum;

/**
 * Which of a name's texts a row holds, the fourth of a text's scopes after
 * its site, map and name: a plain text, or one of the texts a thing has
 * (a field's label, help and description). Each is a text like any other, with its own
 * placeholders, plural forms and audit. Which a name has is its map's
 * (LocalizedStringMap). Stored as a small integer, its value.
 */
enum LocalizedStringPart: int
{
    /** A plain text: what a map of its own names holds. */
    case TEXT = 1;
    /** What a thing is called: a field's label, an enum case's label. */
    case LABEL = 2;
    /**
     * A line under a field on a form, written for the person filling it
     * in: a field's own help, which it has once its English is written.
     */
    case HELP = 3;
    /**
     * What a thing is, as the API reference says it: a field's
     * description, an operation's or a tag's beside its summary. Every
     * field has one; a field's help can be its description.
     */
    case DESCRIPTION = 4;
}
