<?php

declare(strict_types=1);

namespace App\Ordering\Domain;

use App\Ordering\Domain\Event\OrderCancelled;
use App\Ordering\Domain\Event\OrderConfirmed;
use App\Ordering\Domain\Event\OrderPlaced;
use App\Shared\Domain\AggregateRoot;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\OrderId;
use App\Shared\Domain\Totals;
use DateTimeImmutable;

/**
 * Aggregate root: an order and its items.
 * Status changes only through confirmPayment() / cancel(), guarded by the state machine.
 * Every change RECORDS an event; other modules react to those events.
 */
final class Order extends AggregateRoot
{
    /** @param list<OrderItem> $items */
    private function __construct(
        public readonly OrderId $id,
        public readonly CustomerId $customerId,
        private readonly array $items,
        public readonly Totals $totals,
        private OrderStatus $status,
        public readonly DateTimeImmutable $createdAt,
    ) {
    }

    /** @param list<OrderItem> $items */
    public static function place(OrderId $id, CustomerId $customerId, array $items, DateTimeImmutable $now): self
    {
        if ($items === []) {
            throw new CannotPlaceEmptyOrder();
        }
        $totals = Totals::forLines(array_map(static fn (OrderItem $i) => $i->lineTotal(), $items));

        $order = new self($id, $customerId, $items, $totals, OrderStatus::PendingPayment, $now);
        $order->recordThat(new OrderPlaced($id->value, $customerId->value, $order->eventLines(), $totals->total->cents, $now));

        return $order;
    }

    /** @param list<OrderItem> $items */
    public static function reconstitute(
        OrderId $id,
        CustomerId $customerId,
        array $items,
        Totals $totals,
        OrderStatus $status,
        DateTimeImmutable $createdAt,
    ): self {
        return new self($id, $customerId, $items, $totals, $status, $createdAt); // no events: nothing happened
    }

    public function confirmPayment(DateTimeImmutable $now): void
    {
        $this->transitionTo(OrderStatus::Confirmed);
        $this->recordThat(new OrderConfirmed($this->id->value, $this->customerId->value, $this->eventLines(), $this->totals->total->cents, $now));
    }

    public function cancel(DateTimeImmutable $now): void
    {
        $this->transitionTo(OrderStatus::Cancelled);
        $this->recordThat(new OrderCancelled($this->id->value, $this->eventLines(), $now));
    }

    public function isOwnedBy(CustomerId $customerId): bool
    {
        return $this->customerId->equals($customerId);
    }

    public function status(): OrderStatus
    {
        return $this->status;
    }

    /** @return list<OrderItem> */
    public function items(): array
    {
        return $this->items;
    }

    private function transitionTo(OrderStatus $next): void
    {
        if (!$this->status->canTransitionTo($next)) {
            throw new InvalidOrderStateTransition($this->status, $next);
        }
        $this->status = $next;
    }

    /** @return list<array{productId: int, quantity: int}> */
    private function eventLines(): array
    {
        return array_map(static fn (OrderItem $i) => $i->toEventLine(), $this->items);
    }
}
