<?php

declare(strict_types=1);

namespace App\Cart\Application\Query;

use App\Shared\Domain\CustomerId;

/**
 * Read side of the Cart module: the cart as the customer SEES it,
 * with current product names and prices.
 * Also the Cart module's public read API for other modules (Ordering uses it at checkout).
 */
interface CartQuery
{
    public function activeCartOf(CustomerId $customerId): ?CartView;

    public function itemOf(CustomerId $customerId, int $itemId): ?CartItemView;
}
