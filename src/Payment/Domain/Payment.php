<?php

declare(strict_types=1);

namespace App\Payment\Domain;

use App\Shared\Domain\Money;
use App\Shared\Domain\OrderId;
use DateTimeImmutable;

/**
 * One payment attempt. It refers to the order by OrderId only:
 * the Payment module never holds Ordering's Order object.
 */
final readonly class Payment
{
    private function __construct(
        public PaymentId $id,
        public OrderId $orderId,
        public Money $amount,
        public PaymentStatus $status,
        public DateTimeImmutable $createdAt,
    ) {
    }

    public static function succeeded(PaymentId $id, OrderId $orderId, Money $amount, DateTimeImmutable $now): self
    {
        return new self($id, $orderId, $amount, PaymentStatus::Succeeded, $now);
    }

    public static function failed(PaymentId $id, OrderId $orderId, Money $amount, DateTimeImmutable $now): self
    {
        return new self($id, $orderId, $amount, PaymentStatus::Failed, $now);
    }

    public function isSuccessful(): bool
    {
        return $this->status === PaymentStatus::Succeeded;
    }
}
