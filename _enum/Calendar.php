<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_enum;

use ZanHosting\ZanLingo\_dto\CalendarDate;
use ZanHosting\ZanUtils\_dto\PointInTime;
use function gmdate;
use function intdiv;
use function max;
use function min;

/**
 * Calendar used by a language when displaying web dates: Solar Hijri for
 * Persian, Buddhist year for Thai, and Gregorian for all other languages.
 * Days are calculated in UTC.
 * Calendars can be added in any version, so a `match` on them needs a default.
 */
enum Calendar
{
    case GREGORIAN;
    case BUDDHIST;
    case SOLAR_HIJRI;

    /** Unix day 0 (1 January 1970) as a Julian day number. */
    private const int UNIX_EPOCH_JULIAN_DAY = 2_440_588;

    /** Years where the Solar Hijri leap cycle shifts (break points in the jalaali algorithm). */
    private const array SOLAR_HIJRI_BREAKS = [
        -61,
        9,
        38,
        199,
        426,
        686,
        756,
        818,
        1111,
        1181,
        1210,
        1635,
        2060,
        2097,
        2192,
        2262,
        2324,
        2394,
        2456,
        3178,
    ];

    /** Unicode locale extension calendar identifier (`-u-ca-`), matching `Intl.DateTimeFormat`. */
    public function unicodeName(): string
    {
        return match ($this) {
            self::GREGORIAN => 'gregory',
            self::BUDDHIST => 'buddhist',
            self::SOLAR_HIJRI => 'persian',
        };
    }

    /** Converts `$pointInTime` to a calendar date in UTC. */
    public function dateOf(PointInTime $pointInTime): CalendarDate
    {
        $unixSeconds = $pointInTime->unixSeconds();
        $gregorian = new CalendarDate(
            year: (int)gmdate(format: 'Y', timestamp: $unixSeconds),
            month: max(
                1,
                min(12, (int)gmdate(format: 'n', timestamp: $unixSeconds)),
            ),
            day: (int)gmdate(format: 'j', timestamp: $unixSeconds),
        );
        return match ($this) {
            self::GREGORIAN => $gregorian,
            self::BUDDHIST => new CalendarDate(
                year: $gregorian->year + 543,
                month: $gregorian->month,
                day: $gregorian->day,
            ),
            self::SOLAR_HIJRI => self::solarHijri(
                julianDay: intdiv(num1: $unixSeconds, num2: 86_400)
                    - ($unixSeconds < 0 && $unixSeconds % 86_400 !== 0 ? 1 : 0)
                    + self::UNIX_EPOCH_JULIAN_DAY,
                gregorianYear: $gregorian->year,
            ),
        };
    }

    /**
     * Converts a Julian day number to a Solar Hijri date. Each year starts on
     * the March equinox computed via Borkowski's leap rule (matching Iran's
     * official calendar for years 1178 to 3177).
     */
    private static function solarHijri(
        int $julianDay,
        int $gregorianYear,
    ): CalendarDate {
        $year = $gregorianYear - 621;
        [$leap, $march] = self::solarHijriYear(
            year: $year,
            gregorianYear: $gregorianYear,
        );
        $daysSinceNewYear =
            $julianDay
            - self::julianDayOf(
                year: $gregorianYear,
                month: 3,
                day: $march,
            );
        if ($daysSinceNewYear >= 0) {
            if ($daysSinceNewYear <= 185) {
                // The first six months have 31 days.
                return new CalendarDate(
                    year: $year,
                    month: max(
                        1,
                        min(6, 1 + intdiv(num1: $daysSinceNewYear, num2: 31)),
                    ),
                    day: ($daysSinceNewYear % 31) + 1,
                );
            }
            $daysIntoSecondHalf = $daysSinceNewYear - 186;
        } else {
            $year--;
            $daysIntoSecondHalf =
                $daysSinceNewYear
                + 179
                + (
                    $leap === 1
                        ? 1
                        : 0
                );
        }
        // The next five have 30 days, and the last 29, or 30 in a leap year.
        return new CalendarDate(
            year: $year,
            month: max(
                7,
                min(12, 7 + intdiv(num1: $daysIntoSecondHalf, num2: 30)),
            ),
            day: ($daysIntoSecondHalf % 30) + 1,
        );
    }

    /**
     * @return array{int, int} Returns the position in the leap cycle (0 is a leap year)
     *     and the Gregorian March day on which Solar Hijri `$year` begins.
     */
    private static function solarHijriYear(int $year, int $gregorianYear): array
    {
        $leapDays = -14;
        $cycleStart = self::SOLAR_HIJRI_BREAKS[0];
        $jump = 0;
        foreach (self::SOLAR_HIJRI_BREAKS as $index => $cycleEnd) {
            if ($index === 0) {
                continue;
            }
            $jump = $cycleEnd - $cycleStart;
            if ($year < $cycleEnd) {
                break;
            }
            $leapDays +=
                (intdiv(num1: $jump, num2: 33) * 8)
                + intdiv(
                    num1: $jump % 33,
                    num2: 4,
                );
            $cycleStart = $cycleEnd;
        }
        $yearsIntoCycle = $year - $cycleStart;
        $leapDays +=
            (intdiv(num1: $yearsIntoCycle, num2: 33) * 8)
            + intdiv(
                num1: ($yearsIntoCycle % 33) + 3,
                num2: 4,
            );
        if ($jump % 33 === 4 && $jump - $yearsIntoCycle === 4) {
            $leapDays++;
        }
        $gregorianLeapDays =
            intdiv(num1: $gregorianYear, num2: 4)
                - intdiv(
                    num1: (intdiv(num1: $gregorianYear, num2: 100) + 1) * 3,
                    num2: 4,
                )
            - 150;
        $march = 20 + $leapDays - $gregorianLeapDays;
        if ($jump - $yearsIntoCycle < 6) {
            $yearsIntoCycle =
                $yearsIntoCycle - $jump
                + (
                    intdiv(
                        num1: $jump + 4,
                        num2: 33,
                    ) * 33
                );
        }
        $leap = ((($yearsIntoCycle + 1) % 33) - 1) % 4;
        return [$leap === -1 ? 4 : $leap, $march];
    }

    /** Computes the Julian day number for a Gregorian date. */
    private static function julianDayOf(int $year, int $month, int $day): int
    {
        $julianDay =
            intdiv(
                num1: ($year + intdiv(num1: $month - 8, num2: 6) + 100_100)
                    * 1461,
                num2: 4,
            )
                + intdiv(num1: (153 * (($month + 9) % 12)) + 2, num2: 5)
                + $day
            - 34_840_408;
        return (
            $julianDay
            - intdiv(
                num1: intdiv(
                    num1: $year
                        + 100_100
                        + intdiv(
                            num1: $month - 8,
                            num2: 6,
                        ),
                    num2: 100,
                ) * 3,
                num2: 4,
            )
                + 752
        );
    }
}
