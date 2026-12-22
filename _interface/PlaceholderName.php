<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_interface;

use BackedEnum;

/**
 * A name a text's bracket may hold (`{solar_system_name}`): a case of a
 * string-backed enum, whose value is the name between the braces. A
 * vocabulary of names is an enum of its own; a text's map declares which
 * names it takes, and code hands each value under its case
 * (PlaceholderValue).
 */
interface PlaceholderName extends BackedEnum {}
