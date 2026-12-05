<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\JsonResponse;
use App\Http\MoneyFormatter;
use App\Http\Request;
use App\Repository\ProductRepository;

/**
 * Read-only list with no business rules, so it talks to the repository directly.
 * Adding a "ProductService" that only passes the call through would be empty ceremony.
 */
final class ProductController
{
    public function __construct(private readonly ProductRepository $products)
    {
    }

    public function list(Request $request): JsonResponse
    {
        $rows = array_map(
            static fn (array $p): array => array_merge($p, ['price' => MoneyFormatter::euros($p['price'])]),
            $this->products->allWithStock(),
        );

        return new JsonResponse(200, $rows);
    }
}
