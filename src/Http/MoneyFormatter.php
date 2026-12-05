<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Inside the app money is always integer cents. Only when we build the JSON
 * do we turn it into euros (2500 -> 25, 999 -> 9.99).
 */
final class MoneyFormatter
{
    public static function euros(int $cents): int|float
    {
        return $cents / 100;
    }
}
