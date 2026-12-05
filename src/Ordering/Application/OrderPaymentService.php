<?php

declare(strict_types=1);

namespace App\Ordering\Application;

use App\Ordering\Domain\OrderNotFound;
use App\Ordering\Domain\OrderRepository;
use App\Shared\Application\EventBus;
use App\Shared\Application\TransactionManager;
use App\Shared\Domain\OrderId;
use DateTimeImmutable;

/**
 * Ordering's public commands for the payment outcome. Called by the Payment module
 * (through its adapter). OrderConfirmed / OrderCancelled then tell Inventory what to do.
 */
final class OrderPaymentService
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly EventBus $events,
        private readonly TransactionManager $transactions,
    ) {
    }

    public function confirmPayment(OrderId $orderId): void
    {
        $this->transactions->run(function () use ($orderId): void {
            $order = $this->orders->find($orderId) ?? throw new OrderNotFound($orderId);
            $order->confirmPayment(new DateTimeImmutable()); // state machine: throws if not PENDING_PAYMENT
            $this->orders->save($order);
            $this->events->publish(...$order->releaseEvents());
        });
    }

    public function cancel(OrderId $orderId): void
    {
        $this->transactions->run(function () use ($orderId): void {
            $order = $this->orders->find($orderId) ?? throw new OrderNotFound($orderId);
            $order->cancel(new DateTimeImmutable());
            $this->orders->save($order);
            $this->events->publish(...$order->releaseEvents());
        });
    }
}
