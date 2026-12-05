<?php

declare(strict_types=1);

namespace App\Ordering\Domain;

use App\Shared\Domain\DomainException;

final class CannotPlaceEmptyOrder extends DomainException
{
    public function __construct()
    {
        parent::__construct('Your cart is empty');
    }
}
