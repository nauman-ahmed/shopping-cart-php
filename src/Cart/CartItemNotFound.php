<?php

declare(strict_types=1);

namespace App\Cart;

use App\Shared\DomainException;

final class CartItemNotFound extends DomainException
{
    public function __construct(int $itemId)
    {
        parent::__construct("Cart item $itemId not found");
    }
}
