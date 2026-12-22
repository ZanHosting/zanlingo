<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

use ZanHosting\ZanUtils\_dto\PointInTime;

/**
 * A day inside a text's bracket, written in the sentence's own language,
 * calendar and digits ("15 Nov 2025"), as ZanLingo::readableDate()
 * writes it. An email composed now and written later, in its reader's
 * language, carries its dates as these.
 */
final readonly class ReadableDate
{
    public function __construct(
        public PointInTime $pointInTime,
    ) {}
}
