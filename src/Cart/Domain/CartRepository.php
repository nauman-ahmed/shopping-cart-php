<?php

declare(strict_types=1);

namespace App\Cart\Domain;

use App\Shared\Domain\CustomerId;

interface CartRepository
{
    public function nextIdentity(): CartId;

    public function nextItemIdentity(): CartItemId;

    public function activeCartFor(CustomerId $customerId): ?Cart;

    public function save(Cart $cart): void;
}
