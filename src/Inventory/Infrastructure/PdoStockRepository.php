<?php

declare(strict_types=1);

namespace App\Inventory\Infrastructure;

use App\Inventory\Domain\Stock;
use App\Inventory\Domain\StockRepository;
use App\Shared\Domain\ConcurrencyConflict;
use App\Shared\Domain\ProductId;
use App\Shared\Infrastructure\VersionTracker;
use PDO;
use RuntimeException;

final class PdoStockRepository implements StockRepository
{
    private readonly VersionTracker $versions;

    public function __construct(private readonly PDO $pdo)
    {
        $this->versions = new VersionTracker();
    }

    public function get(ProductId $productId): Stock
    {
        $stmt = $this->pdo->prepare('SELECT available, reserved, sold, version FROM inventory WHERE product_id = ?');
        $stmt->execute([$productId->value]);
        $row = $stmt->fetch() ?: throw new RuntimeException("No inventory row for product {$productId->value}");

        $stock = new Stock($productId, $row['available'], $row['reserved'], $row['sold']);
        $this->versions->remember($stock, $row['version']);

        return $stock;
    }

    /**
     * Optimistic locking: only update if the version is still the one we loaded.
     * Another request saved in between -> version moved on -> 0 rows -> refuse.
     */
    public function save(Stock $stock): void
    {
        $loadedVersion = $this->versions->versionOf($stock)
            ?? throw new RuntimeException('Stock must be loaded through this repository before saving');

        $stmt = $this->pdo->prepare(
            'UPDATE inventory SET available = ?, reserved = ?, sold = ?, version = version + 1
             WHERE product_id = ? AND version = ?',
        );
        $stmt->execute([$stock->available(), $stock->reserved(), $stock->sold(), $stock->productId->value, $loadedVersion]);

        if ($stmt->rowCount() !== 1) {
            throw ConcurrencyConflict::for('Stock of product', $stock->productId->value);
        }
        $this->versions->remember($stock, $loadedVersion + 1);
    }
}
