<?php

declare(strict_types=1);

namespace App\Catalog;

use App\Shared\Money;

/**
 * Entity: has an identity (id). Two products with the same name and price
 * are still two different products.
 */
final readonly class Product
{
    public function __construct(
        public int $id,
        public string $name,
        public Money $price,
    ) {
    }
}
