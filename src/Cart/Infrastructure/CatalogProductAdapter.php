<?php

declare(strict_types=1);

namespace App\Cart\Infrastructure;

use App\Cart\Application\Port\ProductCatalog;
use App\Catalog\Domain\ProductRepository;
use App\Shared\Domain\ProductId;

/**
 * Adapter: implements the Cart's port using the Catalog module.
 * This is the ONLY Cart class that knows the Catalog module exists.
 * If Catalog became a separate service, only this class would change (to an HTTP call).
 */
final class CatalogProductAdapter implements ProductCatalog
{
    public function __construct(private readonly ProductRepository $products)
    {
    }

    public function exists(ProductId $productId): bool
    {
        return $this->products->find($productId) !== null;
    }
}
