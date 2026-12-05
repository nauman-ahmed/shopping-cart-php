<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use App\Shared\Domain\ProductId;

interface ProductRepository
{
    public function find(ProductId $id): ?Product;
}
