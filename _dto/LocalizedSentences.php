<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_dto;

use ZanHosting\ZanLingo\_interface\LocalizedString;

/**
 * Several texts, each a whole sentence, that one bracket holds in turn:
 * ZanLingo writes each in the reader's language and joins them as that
 * language joins sentences (Language::sentenceSeparator()), such as a
 * password's warning and the suggestions after it.
 */
final readonly class LocalizedSentences
{
    /** @param list<LocalizedString|LocalizedText> $sentences */
    public function __construct(public array $sentences) {}
}
