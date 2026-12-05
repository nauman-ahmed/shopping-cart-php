<?php

declare(strict_types=1);

namespace App\Ordering;

use App\Shared\DomainException;

final class OrderNotFound extends DomainException
{
    public function __construct(int $orderId)
    {
        parent::__construct("Order $orderId not found");
    }
}
