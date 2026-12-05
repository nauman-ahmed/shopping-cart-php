<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * Value object: subtotal + shipping = total. The shipping rule lives here, once,
 * and is used by both the cart (live totals) and the order (stored totals).
 */
final readonly class Totals
{
    public const int SHIPPING_CENTS = 500;

    private function __construct(
        public Money $subtotal,
        public Money $shipping,
        public Money $total,
    ) {
    }

    /** @param list<Money> $lineTotals one entry per cart/order line */
    public static function forLines(array $lineTotals): self
    {
        $subtotal = array_reduce($lineTotals, static fn (Money $sum, Money $line) => $sum->add($line), Money::zero());
        $shipping = $lineTotals === [] ? Money::zero() : Money::eur(self::SHIPPING_CENTS);

        return new self($subtotal, $shipping, $subtotal->add($shipping));
    }

    /**
     * For orders loaded from the database: use the totals that were stored at purchase time,
     * not today's rules. If shipping becomes €7 next year, old orders must still say €5.
     */
    public static function restore(Money $subtotal, Money $shipping, Money $total): self
    {
        return new self($subtotal, $shipping, $total);
    }
}
