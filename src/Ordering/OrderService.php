<?php

declare(strict_types=1);

namespace App\Ordering;

final class OrderService
{
    public function __construct(private readonly OrderRepository $orders)
    {
    }

    /** @return list<Order> */
    public function listForCustomer(int $customerId): array
    {
        return $this->orders->listForCustomer($customerId);
    }

    public function getForCustomer(int $customerId, int $orderId): Order
    {
        $order = $this->orders->find($orderId) ?? throw new OrderNotFound($orderId);
        if (!$order->isOwnedBy($customerId)) {
            throw new OrderBelongsToAnotherCustomer();
        }

        return $order;
    }
}
