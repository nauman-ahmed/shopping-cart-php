<?php

declare(strict_types=1);

namespace App\Ordering;

use App\Shared\DomainException;

final class OrderBelongsToAnotherCustomer extends DomainException
{
    public function __construct()
    {
        parent::__construct('This is not your order');
    }
}
