<?php

declare(strict_types=1);

namespace App\Cart\Domain;

enum CartStatus: string
{
    case Active = 'ACTIVE';
    case CheckedOut = 'CHECKED_OUT';
}
