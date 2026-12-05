<?php

declare(strict_types=1);

namespace App\Ordering\Domain\Event;

use App\Shared\Domain\DomainEvent;
use DateTimeImmutable;

/**
 * Published contract of the Ordering module. Only primitives, so it can be stored
 * in the outbox as JSON and read by any consumer (Inventory, Cart, an e-mail worker...).
 */
final readonly class OrderPlaced implements DomainEvent
{
    /** @param list<array{productId: int, quantity: int}> $lines */
    public function __construct(
        public int $orderId,
        public int $customerId,
        public array $lines,
        public int $totalCents,
        private DateTimeImmutable $occurredAt,
    ) {
    }

    public function eventName(): string
    {
        return 'ordering.order_placed';
    }

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function payload(): array
    {
        return ['orderId' => $this->orderId, 'customerId' => $this->customerId, 'lines' => $this->lines, 'totalCents' => $this->totalCents];
    }
}
