<?php

declare(strict_types=1);

namespace App\Cart\Application\Query;

use App\Shared\Domain\Money;

final readonly class CartItemView
{
    public function __construct(
        public int $id,
        public int $productId,
        public string $productName,
        public int $quantity,
        public Money $unitPrice, // current catalog price
    ) {
    }

    public function lineTotal(): Money
    {
        return $this->unitPrice->multiply($this->quantity);
    }
}
