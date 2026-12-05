<?php

declare(strict_types=1);

namespace App\Ordering\Domain;

use App\Shared\Domain\DomainException;

final class InvalidOrderStateTransition extends DomainException
{
    public function __construct(OrderStatus $from, OrderStatus $to)
    {
        parent::__construct("Order is {$from->value} and cannot become {$to->value}");
    }
}
