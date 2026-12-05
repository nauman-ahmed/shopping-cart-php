<?php

declare(strict_types=1);

namespace App\Ordering\Domain;

use App\Shared\Domain\DomainException;
use App\Shared\Domain\OrderId;

final class OrderNotFound extends DomainException
{
    public function __construct(OrderId $orderId)
    {
        parent::__construct("Order {$orderId->value} not found");
    }
}
