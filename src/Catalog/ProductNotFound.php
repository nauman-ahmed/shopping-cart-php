<?php

declare(strict_types=1);

namespace App\Catalog;

use App\Shared\DomainException;

final class ProductNotFound extends DomainException
{
    public function __construct(int $productId)
    {
        parent::__construct("Product $productId does not exist");
    }
}
