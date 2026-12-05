<?php

declare(strict_types=1);

namespace App\Cart;

use App\Shared\Money;
use App\Shared\Quantity;
use LogicException;

/**
 * Entity INSIDE the Cart aggregate. Outside code never changes a CartItem directly;
 * it asks the Cart (the aggregate root), which then calls setQuantity().
 */
final class CartItem
{
    public function __construct(
        private ?int $id,                 // null until the repository saves it
        public readonly int $productId,
        public readonly string $productName,
        public readonly Money $unitPrice, // the CURRENT product price (loaded fresh every time)
        private Quantity $quantity,
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function quantity(): Quantity
    {
        return $this->quantity;
    }

    public function lineTotal(): Money
    {
        return $this->unitPrice->multiply($this->quantity->value);
    }

    /** @internal only Cart may call this */
    public function setQuantity(Quantity $quantity): void
    {
        $this->quantity = $quantity;
    }

    /** @internal only the repository may call this, right after INSERT */
    public function assignId(int $id): void
    {
        if ($this->id !== null) {
            throw new LogicException('CartItem already has an id');
        }
        $this->id = $id;
    }
}
