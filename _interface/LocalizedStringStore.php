<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_interface;

use ZanHosting\ZanLingo\_enum\Language;

/**
 * Where ZanLingo finds the words of its texts: a package's files on their
 * own (FileLocalizedStringStore), or an application's own store, such as
 * a database table. ZanLingo asks it for one map's words at a time and does
 * everything else itself (the plural form, the brackets, the parts), so
 * two stores that hand back the same arrays answer every text the same.
 */
interface LocalizedStringStore
{
    /**
     * One map's words in one language, by part, plural form and name, as
     * the parts' and the forms' values number them: empty where the store
     * holds none, so ZanLingo shows the map's texts in English; null
     * when they can't be read now, which ZanLingo treats the same.
     *
     * @return array<int, array<int, array<string, string>>>|null
     */
    public function mapWords(
        Language $language,
        string $owner,
        string $map,
    ): ?array;
}
