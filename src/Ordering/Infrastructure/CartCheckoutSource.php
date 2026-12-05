<?php

declare(strict_types=1);

namespace App\Ordering\Infrastructure;

use App\Cart\Application\Query\CartItemView;
use App\Cart\Application\Query\CartQuery;
use App\Ordering\Application\Port\CheckoutLine;
use App\Ordering\Application\Port\CheckoutSource;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;

/**
 * Adapter (anti-corruption layer): translates the Cart module's view into Ordering's CheckoutLine.
 * The only Ordering class that knows the Cart module exists.
 */
final class CartCheckoutSource implements CheckoutSource
{
    public function __construct(private readonly CartQuery $carts)
    {
    }

    public function linesFor(CustomerId $customerId): array
    {
        $cart = $this->carts->activeCartOf($customerId);
        if ($cart === null) {
            return [];
        }

        return array_map(
            static fn (CartItemView $i) => new CheckoutLine(new ProductId($i->productId), $i->productName, $i->unitPrice, new Quantity($i->quantity)),
            $cart->items,
        );
    }
}
