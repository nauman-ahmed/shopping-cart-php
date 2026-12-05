<?php

declare(strict_types=1);

namespace App\Cart;

/**
 * One repository per AGGREGATE (not per table): it loads and saves
 * the Cart together with all its items.
 */
interface CartRepository
{
    public function activeCartFor(int $customerId): ?Cart;

    /** Inserts or updates the cart and makes the items in the DB match the items in the object. */
    public function save(Cart $cart): void;
}
