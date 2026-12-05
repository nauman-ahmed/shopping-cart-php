<?php

declare(strict_types=1);

namespace App\Ordering\Domain\Event;

use App\Shared\Domain\DomainEvent;
use DateTimeImmutable;

final readonly class OrderCancelled implements DomainEvent
{
    /** @param list<array{productId: int, quantity: int}> $lines */
    public function __construct(
        public int $orderId,
        public array $lines,
        private DateTimeImmutable $occurredAt,
    ) {
    }

    public function eventName(): string
    {
        return 'ordering.order_cancelled';
    }

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function payload(): array
    {
        return ['orderId' => $this->orderId, 'lines' => $this->lines];
    }
}
