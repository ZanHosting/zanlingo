<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

/**
 * A size in bytes inside a text's bracket, written in the sentence's own
 * language in binary units as ZanLingo::readableBytes() writes it
 * ("1.23 MiB", "1,23 MiB").
 */
final readonly class ReadableBytes
{
    public function __construct(
        public int|float $bytes,
    ) {}
}
