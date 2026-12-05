<?php

declare(strict_types=1);

namespace App\Ordering\Domain\Event;

use App\Shared\Domain\DomainEvent;
use DateTimeImmutable;

/** The event the design doc calls ORDER_CONFIRMED: triggers e-mail, invoice, fulfilment. */
final readonly class OrderConfirmed implements DomainEvent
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
        return 'ordering.order_confirmed';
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
