<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use App\Shared\Domain\Money;
use App\Shared\Domain\ProductId;

/**
 * Entity: identified by its ProductId. In this app products are only read
 * (no admin endpoints yet), so the entity has no behaviour.
 */
final readonly class Product
{
    public function __construct(
        public ProductId $id,
        public string $name,
        public Money $price,
    ) {
    }
}
