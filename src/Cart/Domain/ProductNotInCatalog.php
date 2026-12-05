<?php

declare(strict_types=1);

namespace App\Cart\Domain;

use App\Shared\Domain\DomainException;
use App\Shared\Domain\ProductId;

/**
 * The Cart module's own exception. It does not reuse anything from Catalog:
 * modules only share ids (shared kernel), not classes.
 */
final class ProductNotInCatalog extends DomainException
{
    public function __construct(ProductId $productId)
    {
        parent::__construct("Product {$productId->value} does not exist");
    }
}
