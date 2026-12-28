<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

/**
 * A monetary amount passed into a placeholder, formatted in the surrounding
 * sentence's language using `ZanLingo::readableMoney()` ("12.00 USD", "12,00 USD",
 * "1,200 JPY")—digits, grouping, decimal mark, and ISO 4217 code, never a symbol.
 */
final readonly class ReadableMoney
{
    /**
     * @param int $minorUnits A whole number of the currency's minor unit (cents for the dollar, the yen itself for the yen).
     * @param int $minorUnitDigits How many digits of the amount are the minor unit: 2 for the dollar, 0 for the yen.
     * @param string $currencyCode The currency's ISO 4217 letters, such as USD.
     */
    public function __construct(
        public int $minorUnits,
        public int $minorUnitDigits,
        public string $currencyCode,
    ) {}
}
