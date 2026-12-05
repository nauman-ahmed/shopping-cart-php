<?php

declare(strict_types=1);

namespace App\Ordering\Application;

use App\Ordering\Application\Port\CheckoutLine;
use App\Ordering\Application\Port\CheckoutSource;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderItem;
use App\Ordering\Domain\OrderRepository;
use App\Shared\Application\EventBus;
use App\Shared\Application\TransactionManager;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\OrderId;
use DateTimeImmutable;

/**
 * Use case: place an order. Ordering touches ONLY its own aggregate (Order).
 * Everything else happens through the OrderPlaced event:
 *   Inventory reserves stock, Cart marks itself checked out.
 * Handlers run synchronously in this transaction, so if Inventory throws
 * InsufficientStock, the order is rolled back too.
 */
final class CheckoutService
{
    public function __construct(
        private readonly CheckoutSource $source,
        private readonly OrderRepository $orders,
        private readonly EventBus $events,
        private readonly TransactionManager $transactions,
    ) {
    }

    public function placeOrder(CustomerId $customerId): OrderId
    {
        return $this->transactions->run(function () use ($customerId): OrderId {
            $items = array_map(
                static fn (CheckoutLine $l) => new OrderItem($l->productId, $l->productName, $l->unitPrice, $l->quantity),
                $this->source->linesFor($customerId),
            );

            $order = Order::place($this->orders->nextIdentity(), $customerId, $items, new DateTimeImmutable());
            $this->orders->save($order);
            $this->events->publish(...$order->releaseEvents());

            return $order->id;
        });
    }
}
