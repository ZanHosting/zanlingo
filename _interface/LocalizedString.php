<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_interface;

use UnitEnum;

/**
 * The name of a text a person reads, in a map of its own: each case of an
 * enum that implements this is one text, and the enum's attributes say
 * whose text it is and what it takes (LocalizedStringMap::declaredBy()),
 * which makes its map. Code
 * holds the name, never the words: a store keeps them under the map's
 * scopes and the case's name, and a case's name stands in for its text
 * where the reader's language has no words for it.
 */
interface LocalizedString extends UnitEnum {}
