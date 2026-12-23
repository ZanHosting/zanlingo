<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_enum;

/** Reading direction for a language (used for HTML `dir`). */
enum TextDirection: string
{
    case LEFT_TO_RIGHT = 'ltr';
    case RIGHT_TO_LEFT = 'rtl';
}
