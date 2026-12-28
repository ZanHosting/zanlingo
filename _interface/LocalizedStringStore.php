<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_interface;

use ZanHosting\ZanLingo\_enum\Language;

/**
 * Backing store for translated strings—either shipped package files
 * (`FileLocalizedStringStore`) or an application store such as a database table.
 * ZanLingo requests one enum's translations at a time and handles plural selection, placeholder
 * substitution, and kind lookups itself.
 */
interface LocalizedStringStore
{
    /**
     * Fetches one enum's translations in one language, keyed by kind value,
     * plural form value, and case name. Returns an empty array if absent, or
     * null if temporarily unreadable; ZanLingo falls back to English in both cases.
     *
     * @return array<int, array<int, array<string, string>>>|null
     */
    public function enumWords(
        Language $language,
        string $siteOrPackageName,
        string $enumName,
    ): ?array;
}
