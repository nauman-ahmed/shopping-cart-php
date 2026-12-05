<?php

declare(strict_types=1);

namespace App\Ordering\Application\Query;

use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderItem;
use App\Shared\Domain\Totals;
use DateTimeImmutable;

/**
 * Read DTO handed to the UI and to other modules. They get data, never the Order aggregate,
 * so nobody outside Ordering can call $order->cancel().
 */
final readonly class OrderView
{
    /** @param list<OrderItem> $items immutable value objects, safe to share */
    public function __construct(
        public int $id,
        public int $customerId,
        public string $status,
        public array $items,
        public Totals $totals,
        public DateTimeImmutable $createdAt,
    ) {
    }

    public static function of(Order $order): self
    {
        return new self(
            $order->id->value,
            $order->customerId->value,
            $order->status()->value,
            $order->items(),
            $order->totals,
            $order->createdAt,
        );
    }
}
