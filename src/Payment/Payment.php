<?php

declare(strict_types=1);

namespace App\Payment;

use App\Ordering\Order;
use App\Shared\Money;
use DateTimeImmutable;

/**
 * One payment attempt for an order. Created through named constructors,
 * so the amount ALWAYS comes from the order (never from the client).
 */
final readonly class Payment
{
    private function __construct(
        public int $orderId,
        public Money $amount,
        public PaymentStatus $status,
        public DateTimeImmutable $createdAt,
    ) {
    }

    public static function succeeded(Order $order, DateTimeImmutable $now): self
    {
        return new self((int) $order->id(), $order->totals->total, PaymentStatus::Succeeded, $now);
    }

    public static function failed(Order $order, DateTimeImmutable $now): self
    {
        return new self((int) $order->id(), $order->totals->total, PaymentStatus::Failed, $now);
    }
}
