<?php

declare(strict_types=1);

namespace App\Catalog\UI;

use App\Catalog\Application\Query\ProductCatalogQuery;
use App\Catalog\Application\Query\ProductListItem;
use App\Http\MoneyFormatter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class ProductController
{
    public function __construct(private readonly ProductCatalogQuery $products)
    {
    }

    /** Public: no CustomerId argument, so no login is needed. */
    #[Route('/products', name: 'products_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        return new JsonResponse(array_map(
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
