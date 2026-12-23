<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_interface;

use ZanHosting\ZanLingo\_enum\Language;

/**
 * Backing store for translated strings—either shipped package files
 * (`FileLocalizedStringStore`) or an application store such as a database table.
 * ZanLingo requests one map at a time and handles plural selection, placeholder
 * substitution, and part lookups itself.
 */
interface LocalizedStringStore
{
    /**
     * Fetches one map's translations in one language, keyed by part value,
     * plural form value, and case name. Returns an empty array if absent, or
     * null if temporarily unreadable; ZanLingo falls back to English in both cases.
     *
     * @return array<int, array<int, array<string, string>>>|null
     */
    public function mapWords(
        Language $language,
        string $owner,
        string $map,
    ): ?array;
}
