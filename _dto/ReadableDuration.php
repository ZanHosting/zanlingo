<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

/**
 * How long a span is inside a text's bracket, in its largest whole unit,
 * written in the sentence's own language ("3 days"), as
 * ZanLingo::readableDuration() writes it.
 */
final readonly class ReadableDuration
{
    public function __construct(
        public int $seconds,
    ) {}
}
