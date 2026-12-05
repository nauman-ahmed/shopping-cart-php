<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class ProductRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<array{id: int, name: string, price: int, available: int}> */
    public function allWithStock(): array
    {
        return $this->pdo->query(
            'SELECT p.id, p.name, p.price, i.available
             FROM products p
             JOIN inventory i ON i.product_id = p.id
             ORDER BY p.id',
        )->fetchAll();
    }

    /** @return array{id: int, name: string, price: int}|null */
    public function find(int $productId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, price FROM products WHERE id = ?');
        $stmt->execute([$productId]);

        return $stmt->fetch() ?: null;
    }
}
