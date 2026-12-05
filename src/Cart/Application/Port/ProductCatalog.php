<?php

declare(strict_types=1);

namespace App\Cart\Application\Port;

use App\Shared\Domain\ProductId;

/**
 * Port (hexagonal architecture): what the Cart module NEEDS from the outside world,
 * described in the Cart's own words. The Cart module owns this interface;
 * an adapter in Cart\Infrastructure plugs in the real Catalog module.
 */
interface ProductCatalog
{
    public function exists(ProductId $productId): bool;
}
