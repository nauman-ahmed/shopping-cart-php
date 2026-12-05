<?php

declare(strict_types=1);

namespace App\Cart;

enum CartStatus: string
{
    case Active = 'ACTIVE';
    case CheckedOut = 'CHECKED_OUT';
}
