<?php

declare(strict_types=1);

namespace App\Ordering\Domain;

use App\Shared\Domain\DomainException;

final class OrderBelongsToAnotherCustomer extends DomainException
{
    public function __construct()
    {
        parent::__construct('This is not your order');
    }
}
