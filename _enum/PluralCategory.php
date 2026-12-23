<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_enum;

/**
 * Unicode CLDR plural categories used to select the right wording for a count
 * in each language. Counted texts have one row per category used by that
 * language (`Language::pluralCategories()`); uncounted texts use only `OTHER`.
 * Stored as a small integer.
 */
enum PluralCategory: int
{
    case ZERO = 1;
    case ONE = 2;
    case TWO = 3;
    case FEW = 4;
    case MANY = 5;
    case OTHER = 6;
}
