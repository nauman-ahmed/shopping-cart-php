<?php

declare(strict_types=1);

namespace App\Enum;

enum CartStatus: string
{
    case Active = 'ACTIVE';
    case CheckedOut = 'CHECKED_OUT';
}
