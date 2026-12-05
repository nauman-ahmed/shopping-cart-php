<?php

declare(strict_types=1);

namespace App\Catalog;

use PDO;

/**
 * Read model for GET /products. It joins products with stock and returns plain rows.
 *
 * Why not use the Product entity? Entities exist to PROTECT RULES when data changes.
 * A read-only list changes nothing, so a simple query is clearer and faster.
 * (Separating reads from writes like this is the core idea of CQRS.)
 */
final class ProductListQuery
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<array{id: int, name: string, price: int, available: int}> price in cents */
    public function all(): array
    {
        return $this->pdo->query(
            'SELECT p.id, p.name, p.price, i.available
             FROM products p
             JOIN inventory i ON i.product_id = p.id
             ORDER BY p.id',
        )->fetchAll();
    }
}
