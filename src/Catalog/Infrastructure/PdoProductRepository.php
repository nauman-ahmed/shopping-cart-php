<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductRepository;
use App\Shared\Domain\Money;
use App\Shared\Domain\ProductId;
use PDO;

final class PdoProductRepository implements ProductRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function find(ProductId $id): ?Product
    {
        $stmt = $this->pdo->prepare('SELECT id, name, price FROM products WHERE id = ?');
        $stmt->execute([$id->value]);
        $row = $stmt->fetch();

        return $row ? new Product(new ProductId($row['id']), $row['name'], Money::eur($row['price'])) : null;
    }
}
