<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_enum;

/**
 * Unicode's plural categories (CLDR): which form of the words a count
 * takes in a language. A text with a count has a row per category its
 * language uses (Language::pluralCategories()), and a text without one has
 * only its OTHER row. Stored as a small integer, its value.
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
