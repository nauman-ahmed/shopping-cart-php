<?php

declare(strict_types=1);

namespace App\Catalog\Application\Query;

/**
 * Read side (CQRS): the UI asks the application layer for data,
 * the infrastructure answers with whatever SQL is fastest.
 */
interface ProductCatalogQuery
{
    /** @return list<ProductListItem> */
    public function all(): array;
}
