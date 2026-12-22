<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

use ZanHosting\ZanUtils\_dto\PointInTime;

/**
 * A moment to the minute inside a text's bracket, in UTC, written in the
 * sentence's own language ("15 Nov 2025, 16:29 UTC"), as
 * ZanLingo::readableTime() writes it.
 */
final readonly class ReadableTime
{
    public function __construct(
        public PointInTime $pointInTime,
    ) {}
}
