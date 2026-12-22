<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo;

use DateTimeImmutable;
use DateTimeZone;
use ZanHosting\ZanUtils\_dto\PointInTime;
use function array_flip;
use function intdiv;

/**
 * The time zones a person may choose to read times in, by their IANA
 * names ("Europe/Helsinki"), from PHP's own time zone database
 * (DateTimeZone::listIdentifiers()), which the browsers' Intl knows by the
 * same names. This package keeps no list of its own.
 */
final class TimeZones
{
    /** @var array<string, int>|null */
    private static ?array $known = null;

    /**
     * Every zone's name, in the database's order (by region, then place).
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return DateTimeZone::listIdentifiers();
    }

    /** Whether `$name` is one of names(), spelled exactly. */
    public static function isKnown(string $name): bool
    {
        self::$known ??= array_flip(self::names());
        return isset(self::$known[$name]);
    }

    /**
     * How far the zone `$name`, one of names(), is from UTC at `$at`, in
     * minutes: summer time follows the moment's own date, so a summer and
     * a winter moment in Europe/Helsinki are 180 and 120 minutes ahead.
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
