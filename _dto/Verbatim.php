<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

/**
 * A value shown exactly as it is, the same in every language: a name
 * someone typed, a hostname, an id, a price already written out, words a
 * person stored (a content page, a legal document), a service's own
 * message. Never our own words, which are texts (LocalizedString,
 * LocalizedText), so that every word we write reaches the reader in their
 * language. Wherever words are taken, and inside a text's brackets, a
 * value goes in as one of these.
 */
final readonly class Verbatim
{
    public function __construct(
        public string $value,
    ) {}
}
