<?php

declare(strict_types=1);

namespace App\Catalog\UI;

use App\Catalog\Application\Query\ProductCatalogQuery;
use App\Catalog\Application\Query\ProductListItem;
use App\Http\JsonResponse;
use App\Http\MoneyFormatter;
use App\Http\Request;

final class ProductController
{
    public function __construct(private readonly ProductCatalogQuery $products)
    {
    }

    public function list(Request $request): JsonResponse
    {
        return new JsonResponse(200, array_map(
            static fn (ProductListItem $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'price' => MoneyFormatter::euros($p->price),
                'available' => $p->available,
            ],
            $this->products->all(),
        ));
    }
}
