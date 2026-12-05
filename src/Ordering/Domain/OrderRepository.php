<?php

declare(strict_types=1);

namespace App\Ordering\Domain;

use App\Shared\Domain\CustomerId;
use App\Shared\Domain\OrderId;

interface OrderRepository
{
    public function nextIdentity(): OrderId;

    public function find(OrderId $id): ?Order;

    /** @return list<Order> newest first */
    public function listForCustomer(CustomerId $customerId): array;

    /** @throws \App\Shared\Domain\ConcurrencyConflict if the order changed since it was loaded */
    public function save(Order $order): void;
}
