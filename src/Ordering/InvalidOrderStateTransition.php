<?php

declare(strict_types=1);

namespace App\Ordering;

use App\Shared\DomainException;

final class InvalidOrderStateTransition extends DomainException
{
    public function __construct(OrderStatus $from, OrderStatus $to)
    {
        parent::__construct("Order is {$from->value} and cannot become {$to->value}");
    }
}
