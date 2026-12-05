<?php

declare(strict_types=1);

namespace App\Inventory\Domain;

use App\Shared\Domain\ProductId;

interface StockRepository
{
    public function get(ProductId $productId): Stock;

    /** @throws \App\Shared\Domain\ConcurrencyConflict if the stock changed since it was loaded */
    public function save(Stock $stock): void;
}
