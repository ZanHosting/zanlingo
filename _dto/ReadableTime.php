<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

use ZanHosting\ZanUtils\_dto\PointInTime;

/**
 * A timestamp passed into a placeholder, formatted to the minute in UTC in the
 * surrounding sentence's language using `ZanLingo::readableTime()` ("Nov 15, 2025, 16:29 UTC").
 */
final readonly class ReadableTime
{
    public function __construct(
        public PointInTime $pointInTime,
    ) {}
}
