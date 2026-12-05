<?php

declare(strict_types=1);

namespace App\Cart\Domain;

use App\Shared\Domain\DomainException;

final class EmptyCart extends DomainException
{
    public function __construct()
    {
        parent::__construct('Your cart is empty');
    }
}
