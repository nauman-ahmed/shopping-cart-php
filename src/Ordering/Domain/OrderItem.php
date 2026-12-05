<?php

declare(strict_types=1);

namespace App\Ordering\Domain;

use App\Shared\Domain\Money;
use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;

/**
 * Value object: one line of a placed order, frozen at purchase time (price snapshot).
 * Ordering has its own line type and never touches the Cart's CartItem.
 */
final readonly class OrderItem
{
    public function __construct(
        public ProductId $productId,
        public string $productName,
        public Money $unitPrice,
        public Quantity $quantity,
    ) {
    }

    public function lineTotal(): Money
    {
        return $this->unitPrice->multiply($this->quantity->value);
    }

    /** @return array{productId: int, quantity: int} primitive form for events */
    public function toEventLine(): array
    {
        return ['productId' => $this->productId->value, 'quantity' => $this->quantity->value];
    }
}
