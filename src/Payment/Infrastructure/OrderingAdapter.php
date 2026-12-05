<?php

declare(strict_types=1);

namespace App\Payment\Infrastructure;

use App\Ordering\Application\OrderPaymentService;
use App\Ordering\Application\Query\OrderQueries;
use App\Payment\Application\Port\Orders;
use App\Payment\Application\Port\PayableOrder;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\OrderId;

/**
 * Adapter: implements Payment's port by calling Ordering's PUBLIC application API.
 * Dependency direction is one-way: Payment -> Ordering. Ordering never knows about Payment.
 */
final class OrderingAdapter implements Orders
{
    public function __construct(
        private readonly OrderQueries $queries,
        private readonly OrderPaymentService $commands,
    ) {
    }

    public function find(OrderId $orderId): ?PayableOrder
    {
        $order = $this->queries->find($orderId);

        return $order === null
            ? null
            : new PayableOrder($orderId, new CustomerId($order->customerId), $order->totals->total, $order->status);
    }

    public function markPaid(OrderId $orderId): void
    {
        $this->commands->confirmPayment($orderId);
    }

    public function markPaymentFailed(OrderId $orderId): void
    {
        $this->commands->cancel($orderId);
    }
}
