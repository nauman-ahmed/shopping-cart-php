<?php

declare(strict_types=1);

namespace App\Ordering;

use App\Shared\Totals;
use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;

/**
 * Aggregate root: an order and its items.
 * The only way to change the status is through confirmPayment() / cancel(),
 * and both go through the state machine. "Confirm a cancelled order" is impossible.
 */
final class Order
{
    /** @param list<OrderItem> $items */
    private function __construct(
        private ?int $id,
        public readonly int $customerId,
        private readonly array $items,
        public readonly Totals $totals,
        private OrderStatus $status,
        public readonly DateTimeImmutable $createdAt,
        private readonly int $version,
    ) {
    }

    /** @param list<OrderItem> $items */
    public static function place(int $customerId, array $items, DateTimeImmutable $now): self
    {
        if ($items === []) {
            throw new InvalidArgumentException('An order needs at least one item');
        }
        $totals = Totals::forLines(array_map(static fn (OrderItem $i) => $i->lineTotal(), $items));

        return new self(null, $customerId, $items, $totals, OrderStatus::PendingPayment, $now, 1);
    }

    /** @param list<OrderItem> $items */
    public static function reconstitute(
        int $id,
        int $customerId,
        array $items,
        Totals $totals,
        OrderStatus $status,
        DateTimeImmutable $createdAt,
        int $version,
    ): self {
        return new self($id, $customerId, $items, $totals, $status, $createdAt, $version);
    }

    public function confirmPayment(): void
    {
        $this->transitionTo(OrderStatus::Confirmed);
    }

    public function cancel(): void
    {
        $this->transitionTo(OrderStatus::Cancelled);
    }

    public function isOwnedBy(int $customerId): bool
    {
        return $this->customerId === $customerId;
    }

    public function id(): ?int
    {
        return $this->id;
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

    public function version(): int
    {
        return $this->version;
    }

    /** @internal only the repository may call this, right after INSERT */
    public function assignId(int $id): void
    {
        if ($this->id !== null) {
            throw new LogicException('Order already has an id');
        }
        $this->id = $id;
    }

    private function transitionTo(OrderStatus $next): void
    {
        if (!$this->status->canTransitionTo($next)) {
            throw new InvalidOrderStateTransition($this->status, $next);
        }
        $this->status = $next;
    }
}
