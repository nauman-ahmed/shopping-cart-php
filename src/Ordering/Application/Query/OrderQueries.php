<?php

declare(strict_types=1);

namespace App\Ordering\Application\Query;

use App\Ordering\Domain\OrderBelongsToAnotherCustomer;
use App\Ordering\Domain\OrderNotFound;
use App\Ordering\Domain\OrderRepository;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\OrderId;

final class OrderQueries
{
    public function __construct(private readonly OrderRepository $orders)
    {
    }

    /** @return list<OrderView> */
    public function listForCustomer(CustomerId $customerId): array
    {
        return array_map(OrderView::of(...), $this->orders->listForCustomer($customerId));
    }

    /** For the customer: 404 if missing, 403 if it's someone else's order. */
    public function getForCustomer(CustomerId $customerId, OrderId $orderId): OrderView
    {
        $order = $this->orders->find($orderId) ?? throw new OrderNotFound($orderId);
        if (!$order->isOwnedBy($customerId)) {
            throw new OrderBelongsToAnotherCustomer();
        }

        return OrderView::of($order);
    }

    /** For other modules (e.g. Payment): no ownership rule here, the caller decides. */
    public function find(OrderId $orderId): ?OrderView
    {
        $order = $this->orders->find($orderId);

        return $order === null ? null : OrderView::of($order);
    }
}
