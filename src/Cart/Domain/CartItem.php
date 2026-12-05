<?php

declare(strict_types=1);

namespace App\Cart\Domain;

use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;

/**
 * Entity inside the Cart aggregate: WHICH product and HOW MANY.
 * No name and no price on purpose: those belong to the Catalog and can change
 * at any time. They are looked up when the cart is shown or checked out.
 */
final class CartItem
{
    public function __construct(
        public readonly CartItemId $id,
        public readonly ProductId $productId,
        private Quantity $quantity,
    ) {
    }

    public function quantity(): Quantity
    {
        return $this->quantity;
    }

    /** @internal only Cart may call this */
    public function setQuantity(Quantity $quantity): void
    {
        $this->quantity = $quantity;
    }
}
