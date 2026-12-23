<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo;

use DateTimeImmutable;
use DateTimeZone;
use ZanHosting\ZanUtils\_dto\PointInTime;
use function array_flip;
use function intdiv;

/**
 * Lists IANA time zone names (such as "Europe/Helsinki") directly from PHP's
 * time zone database (`DateTimeZone::listIdentifiers()`), matching the names
 * supported by browsers' `Intl` APIs without maintaining a separate list.
 */
final class TimeZones
{
    /** @var array<string, int>|null */
    private static ?array $known = null;

    /**
     * Returns all time zone names in PHP's database order (region, then city).
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return DateTimeZone::listIdentifiers();
    }

    /** Returns true if `$name` matches an entry in `names()` exactly. */
    public static function isKnown(string $name): bool
    {
        self::$known ??= array_flip(self::names());
        return isset(self::$known[$name]);
    }

    /**
     * Returns the UTC offset in minutes for `$name` at `$at`, accounting for
     * daylight saving time (e.g., 180 in summer and 120 in winter for Europe/Helsinki).
     */
    public static function utcOffsetMinutesAt(string $name, PointInTime $at): int
    {
        return intdiv(
            new DateTimeZone(timezone: $name)->getOffset(
                datetime: new DateTimeImmutable(datetime: '@' . $at->unixSeconds()),
            ),
            60,
        );
    }
}
