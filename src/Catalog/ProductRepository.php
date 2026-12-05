<?php

declare(strict_types=1);

namespace App\Catalog;

/**
 * The business code depends on this interface, not on PDO.
 * The SQL version is PdoProductRepository; a test could use an in-memory version.
 */
interface ProductRepository
{
    public function find(int $productId): ?Product;
}
