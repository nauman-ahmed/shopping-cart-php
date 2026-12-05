<?php

declare(strict_types=1);

namespace App\Inventory;

use App\Shared\ConcurrencyConflict;
use PDO;
use RuntimeException;

final class PdoStockRepository implements StockRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function get(int $productId): Stock
    {
        $stmt = $this->pdo->prepare('SELECT product_id, available, reserved, sold, version FROM inventory WHERE product_id = ?');
        $stmt->execute([$productId]);
        $row = $stmt->fetch() ?: throw new RuntimeException("No inventory row for product $productId");

        return new Stock($row['product_id'], $row['available'], $row['reserved'], $row['sold'], $row['version']);
    }

    /**
     * Optimistic locking: the UPDATE only matches if the version is still the one we loaded.
     * If another request saved in between, the version moved on, 0 rows change, and we refuse.
     * This is the same "atomic conditional update" idea as stage 2, applied to a whole aggregate.
     */
    public function save(Stock $stock): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE inventory
             SET available = ?, reserved = ?, sold = ?, version = version + 1
             WHERE product_id = ? AND version = ?',
        );
        $stmt->execute([$stock->available(), $stock->reserved(), $stock->sold(), $stock->productId, $stock->version()]);

        if ($stmt->rowCount() !== 1) {
            throw ConcurrencyConflict::for('Stock of product', $stock->productId);
        }
    }
}
