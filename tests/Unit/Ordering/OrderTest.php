<?php

declare(strict_types=1);

namespace Tests\Unit\Ordering;

use App\Ordering\Domain\CannotPlaceEmptyOrder;
use App\Ordering\Domain\Event\OrderCancelled;
use App\Ordering\Domain\Event\OrderConfirmed;
use App\Ordering\Domain\Event\OrderPlaced;
use App\Ordering\Domain\InvalidOrderStateTransition;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderItem;
use App\Ordering\Domain\OrderStatus;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\Money;
use App\Shared\Domain\OrderId;
use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class OrderTest extends TestCase
{
    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new DateTimeImmutable('2026-12-05 10:00');
    }

    private function placeOrder(): Order
    {
        return Order::place(new OrderId(1001), new CustomerId(25), [
            new OrderItem(new ProductId(102), 'Laptop', Money::eur(99900), new Quantity(1)),
            new OrderItem(new ProductId(101), 'Wireless Mouse', Money::eur(2500), new Quantity(2)),
        ], $this->now);
    }

    public function testPlacingRecordsOrderPlacedWithLinesAndTotal(): void
    {
        $order = $this->placeOrder();
        $events = $order->releaseEvents();

        self::assertSame(OrderStatus::PendingPayment, $order->status());
        self::assertSame(105400, $order->totals->total->cents);
        self::assertCount(1, $events);
        self::assertInstanceOf(OrderPlaced::class, $events[0]);
        self::assertSame([['productId' => 102, 'quantity' => 1], ['productId' => 101, 'quantity' => 2]], $events[0]->lines);
        self::assertSame([], $order->releaseEvents()); // released events are gone
    }

    public function testCannotPlaceEmptyOrder(): void
    {
        $this->expectException(CannotPlaceEmptyOrder::class);
        Order::place(new OrderId(1), new CustomerId(25), [], $this->now);
    }

    public function testConfirmPaymentRecordsOrderConfirmed(): void
    {
        $order = $this->placeOrder();
        $order->releaseEvents();

        $order->confirmPayment($this->now);

        self::assertSame(OrderStatus::Confirmed, $order->status());
        self::assertInstanceOf(OrderConfirmed::class, $order->releaseEvents()[0]);
    }

    public function testCancelRecordsOrderCancelled(): void
    {
        $order = $this->placeOrder();
        $order->releaseEvents();

        $order->cancel($this->now);

        self::assertInstanceOf(OrderCancelled::class, $order->releaseEvents()[0]);
    }

    public function testCannotConfirmCancelledOrder(): void
    {
        $order = $this->placeOrder();
        $order->cancel($this->now);

        $this->expectException(InvalidOrderStateTransition::class);
        $order->confirmPayment($this->now);
    }

    public function testOwnership(): void
    {
        $order = $this->placeOrder();

        self::assertTrue($order->isOwnedBy(new CustomerId(25)));
        self::assertFalse($order->isOwnedBy(new CustomerId(26)));
    }
}
