<?php

declare(strict_types=1);

namespace App\Inventory;

interface StockRepository
{
    public function get(int $productId): Stock;

    /** @throws \App\Shared\ConcurrencyConflict if the stock changed since it was loaded */
    public function save(Stock $stock): void;
}
