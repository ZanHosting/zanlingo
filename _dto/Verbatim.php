<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

/**
 * Wraps text that should appear verbatim in every language: user input,
 * hostnames, IDs, pre-formatted prices, stored user content, or external service
 * messages. Never wrap our own UI copy here—use `LocalizedString` or
 * `LocalizedText` so readers receive it in their language.
 */
final readonly class Verbatim
{
    public function __construct(
        public string $value,
    ) {}
}
