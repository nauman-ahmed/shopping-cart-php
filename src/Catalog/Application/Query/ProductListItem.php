<?php

declare(strict_types=1);

namespace App\Catalog\Application\Query;

use App\Shared\Domain\Money;

/**
 * Read DTO: exactly the data the product list screen needs. No behaviour.
 */
final readonly class ProductListItem
{
    public function __construct(
        public int $id,
        public string $name,
        public Money $price,
        public int $available,
    ) {
    }
}
