<?php

declare(strict_types=1);

namespace App\Catalog;

use App\Http\JsonResponse;
use App\Http\MoneyFormatter;
use App\Http\Request;

final class ProductController
{
    public function __construct(private readonly ProductListQuery $products)
    {
    }

    public function list(Request $request): JsonResponse
    {
        $rows = array_map(
            static fn (array $p): array => array_merge($p, ['price' => MoneyFormatter::euros($p['price'])]),
            $this->products->all(),
        );

        return new JsonResponse(200, $rows);
    }
}
