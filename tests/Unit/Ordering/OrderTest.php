<?php

declare(strict_types=1);

namespace Tests\Unit\Ordering;

use App\Ordering\InvalidOrderStateTransition;
use App\Ordering\Order;
use App\Ordering\OrderItem;
use App\Ordering\OrderStatus;
use App\Shared\Money;
use App\Shared\Quantity;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class OrderTest extends TestCase
{
    private function placeOrder(): Order
    {
        return Order::place(25, [
            new OrderItem(102, 'Laptop', Money::eur(99900), new Quantity(1)),
            new OrderItem(101, 'Wireless Mouse', Money::eur(2500), new Quantity(2)),
        ], new DateTimeImmutable('2026-12-05 10:00'));
    }

    public function testNewOrderIsPendingWithCalculatedTotals(): void
    {
        $order = $this->placeOrder();

        self::assertSame(OrderStatus::PendingPayment, $order->status());
        self::assertSame(105400, $order->totals->total->cents);
        self::assertNull($order->id()); // not saved yet
    }

    public function testConfirmPayment(): void
    {
        $order = $this->placeOrder();
        $order->confirmPayment();

        self::assertSame(OrderStatus::Confirmed, $order->status());
    }

    public function testCannotConfirmTwice(): void
    {
        $order = $this->placeOrder();
        $order->confirmPayment();

        $this->expectException(InvalidOrderStateTransition::class);
        $order->confirmPayment();
    }

    public function testCannotConfirmCancelledOrder(): void
    {
        $order = $this->placeOrder();
        $order->cancel();

        $this->expectException(InvalidOrderStateTransition::class);
        $order->confirmPayment();
    }

    public function testOwnership(): void
    {
        $order = $this->placeOrder();

        self::assertTrue($order->isOwnedBy(25));
        self::assertFalse($order->isOwnedBy(26));
    }

    public function testStateMachineTable(): void
    {
        self::assertTrue(OrderStatus::PendingPayment->canTransitionTo(OrderStatus::Confirmed));
        self::assertTrue(OrderStatus::PendingPayment->canTransitionTo(OrderStatus::Cancelled));
        self::assertFalse(OrderStatus::Confirmed->canTransitionTo(OrderStatus::Cancelled));
        self::assertFalse(OrderStatus::Cancelled->canTransitionTo(OrderStatus::Confirmed));
    }
}
