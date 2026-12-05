<?php

declare(strict_types=1);

namespace App\Cart\Domain;

use App\Shared\Domain\DomainException;

final class CartItemNotFound extends DomainException
{
    public function __construct(CartItemId $itemId)
    {
        parent::__construct("Cart item {$itemId->value} not found");
    }
}
