<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

/** A calendar date consisting of a year, month (1 to 12), and day of the month. */
final readonly class CalendarDate
{
    /** @param int<1, 12> $month */
    public function __construct(
        public int $year,
        public int $month,
        public int $day,
    ) {}
}
