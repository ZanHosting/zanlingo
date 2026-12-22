<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

/** A day in one calendar: its year, its month (1 to 12) and its day of the month. */
final readonly class CalendarDate
{
    /** @param int<1, 12> $month */
    public function __construct(
        public int $year,
        public int $month,
        public int $day,
    ) {}
}
