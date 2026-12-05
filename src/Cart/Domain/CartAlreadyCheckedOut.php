<?php

declare(strict_types=1);

namespace App\Cart\Domain;

use App\Shared\Domain\DomainException;

final class CartAlreadyCheckedOut extends DomainException
{
    public function __construct(CartId $id)
    {
        parent::__construct("Cart {$id->value} is already checked out");
    }
}
