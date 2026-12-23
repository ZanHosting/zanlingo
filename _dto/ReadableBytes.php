<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

/**
 * A byte count passed into a placeholder, formatted in binary units in the
 * surrounding sentence's language using `ZanLingo::readableBytes()` ("1.23 MiB", "1,23 MiB").
 */
final readonly class ReadableBytes
{
    public function __construct(
        public int|float $bytes,
    ) {}
}
