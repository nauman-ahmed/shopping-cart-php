<?php

declare(strict_types=1);

namespace App\Ordering\Application\Port;

use App\Shared\Domain\Money;
use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;

/**
 * A line to check out, in Ordering's own words (not the Cart's CartItem).
 */
final readonly class CheckoutLine
{
    public function __construct(
        public ProductId $productId,
        public string $productName,
        public Money $unitPrice, // authoritative price from the catalog, never from the client
        public Quantity $quantity,
    ) {
    }
}
