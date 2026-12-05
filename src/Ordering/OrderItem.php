<?php

declare(strict_types=1);

namespace App\Ordering;

use App\Cart\CartItem;
use App\Shared\Money;
use App\Shared\Quantity;

/**
 * Value object: a line of a placed order. Fully immutable: once bought,
 * the name, price and quantity never change (the price snapshot).
 */
final readonly class OrderItem
{
    public function __construct(
        public int $productId,
        public string $productName,
        public Money $unitPrice,
        public Quantity $quantity,
    ) {
    }

    /** Copy the cart line as it is RIGHT NOW: later price changes don't affect this order. */
    public static function snapshotOf(CartItem $item): self
    {
        return new self($item->productId, $item->productName, $item->unitPrice, $item->quantity());
    }

    public function lineTotal(): Money
    {
        return $this->unitPrice->multiply($this->quantity->value);
    }
}
