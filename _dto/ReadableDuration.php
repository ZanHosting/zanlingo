<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

/**
 * A duration passed into a placeholder, formatted in its largest whole unit in
 * the surrounding sentence's language using `ZanLingo::readableDuration()` ("3 days").
 */
final readonly class ReadableDuration
{
    public function __construct(
        public int $seconds,
    ) {}
}
