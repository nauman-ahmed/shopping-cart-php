<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure;

use App\Catalog\Application\Query\ProductCatalogQuery;
use App\Catalog\Application\Query\ProductListItem;
use App\Shared\Domain\Money;
use PDO;

/**
 * Read model: one JOIN, no aggregates. Reads may cross tables freely
 * because they change nothing.
 */
final class SqlProductCatalogQuery implements ProductCatalogQuery
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function all(): array
    {
        $rows = $this->pdo->query(
            'SELECT p.id, p.name, p.price, i.available
             FROM products p
             JOIN inventory i ON i.product_id = p.id
             ORDER BY p.id',
        )->fetchAll();

        return array_map(
            static fn (array $r) => new ProductListItem($r['id'], $r['name'], Money::eur($r['price']), $r['available']),
            $rows,
        );
    }
}
