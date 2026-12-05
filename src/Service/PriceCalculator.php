<?php

declare(strict_types=1);

namespace App\Service;

/**
 * The ONE place where totals are calculated, used by both the cart and checkout.
 * Pure function: no database, no HTTP -> easy to unit test.
 */
final class PriceCalculator
{
    public const int SHIPPING_CENTS = 500;

    /**
     * @param list<array{price: int, quantity: int}> $items
     * @return array{subtotal: int, shipping: int, total: int} all in cents
     */
    public function totals(array $items): array
    {
        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }
        $shipping = $items === [] ? 0 : self::SHIPPING_CENTS;

        return ['subtotal' => $subtotal, 'shipping' => $shipping, 'total' => $subtotal + $shipping];
    }
}
