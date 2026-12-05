<?php

declare(strict_types=1);

namespace App\Catalog;

use App\Shared\Money;
use PDO;

final class PdoProductRepository implements ProductRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function find(int $productId): ?Product
    {
        $stmt = $this->pdo->prepare('SELECT id, name, price FROM products WHERE id = ?');
        $stmt->execute([$productId]);
        $row = $stmt->fetch();

        return $row ? new Product($row['id'], $row['name'], Money::eur($row['price'])) : null;
    }
}
