<?php

declare(strict_types=1);

namespace App\Shared\Domain;

use DateTimeImmutable;

/**
 * Something that HAPPENED in the business, named in the past tense: OrderPlaced, PaymentFailed.
 * Events are how modules talk to each other without knowing each other.
 * They only carry primitive data, so they can be stored as JSON (outbox) or sent to a queue.
 */
interface DomainEvent
{
    /** Stable name, e.g. "ordering.order_placed". Used in the outbox table. */
    public function eventName(): string;

    public function occurredAt(): DateTimeImmutable;

    /** @return array<string, mixed> */
    public function payload(): array;
}
