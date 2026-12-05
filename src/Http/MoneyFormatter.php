<?php

declare(strict_types=1);

namespace App\Http;

use App\Shared\Domain\Money;

/**
 * Inside the app money is a Money object (integer cents). Only when we build
 * the JSON do we turn it into a euro number (2500 -> 25, 999 -> 9.99).
 */
final class MoneyFormatter
{
    public static function euros(Money|int $money): int|float
    {
        $cents = $money instanceof Money ? $money->cents : $money;

        return $cents / 100;
    }
}
