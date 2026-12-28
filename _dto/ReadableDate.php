<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

use ZanHosting\ZanUtils\_dto\PointInTime;

/**
 * A date passed into a placeholder, formatted in the surrounding sentence's
 * language, calendar, and digits using `ZanLingo::readableDate()` ("Nov 15, 2025").
 * Emails composed now and rendered later in the recipient's language carry dates
 * in this form.
 */
final readonly class ReadableDate
{
    public function __construct(
        public PointInTime $pointInTime,
    ) {}
}
