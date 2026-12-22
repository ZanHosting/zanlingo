<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

/**
 * An amount of money inside a text's bracket, written in the sentence's
 * own language as ZanLingo::readableMoney() writes it ("12.00 USD",
 * "12,00 USD", "1,200 JPY"): the amount in the language's digits,
 * grouping and decimal mark, with as many decimals as its currency has,
 * then the currency's ISO 4217 code, never a symbol.
 */
final readonly class ReadableMoney
{
    /**
     * @param int $amount A whole number of the currency's minor unit (cents for the dollar, the yen itself for the yen).
     * @param int $minorUnitDigits How many digits of the amount are the minor unit: 2 for the dollar, 0 for the yen.
     * @param string $currencyCode The currency's ISO 4217 letters, such as USD.
     */
    public function __construct(
        public int $amount,
        public int $minorUnitDigits,
        public string $currencyCode,
    ) {}
}
