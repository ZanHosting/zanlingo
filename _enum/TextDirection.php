<?php

declare(strict_types=1);

namespace ZanHosting\ZanLingo\_enum;

/** Which way a language reads: a page's `dir`. */
enum TextDirection: string
{
    case LEFT_TO_RIGHT = 'ltr';
    case RIGHT_TO_LEFT = 'rtl';
}
