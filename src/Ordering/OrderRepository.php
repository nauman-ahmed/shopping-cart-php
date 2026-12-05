<?php

declare(strict_types=1);

namespace App\Ordering;

interface OrderRepository
{
    public function find(int $orderId): ?Order;

    /** @return list<Order> newest first */
    public function listForCustomer(int $customerId): array;

    /**
     * New order -> INSERT order + items. Existing order -> UPDATE status.
     *
     * @throws \App\Shared\ConcurrencyConflict if the order changed since it was loaded
     */
    public function save(Order $order): void;
}
