<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure;

use App\Shared\Application\EventBus;
use App\Shared\Domain\DomainEvent;
use Closure;
use PDO;

/**
 * Two jobs for every published event:
 *
 * 1. Transactional outbox: store the event in `outbox_events`, in the SAME transaction
 *    as the business change. A separate relay could later send these rows to RabbitMQ/Kafka
 *    (for e-mails, invoices...). If the transaction rolls back, the event is gone too,
 *    so we never announce something that didn't happen.
 *
 * 2. Call the in-process handlers right away, inside the same transaction.
 *    If a handler throws (e.g. InsufficientStock), the whole use case rolls back.
 *    Simple and strongly consistent; the price is that modules aren't independent at runtime.
 */
final class SynchronousEventBus implements EventBus
{
    /** @var array<class-string<DomainEvent>, list<Closure(DomainEvent): void>> */
    private array $handlers = [];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @template E of DomainEvent
     * @param class-string<E> $eventClass
     * @param callable(E): void $handler
     */
    public function subscribe(string $eventClass, callable $handler): void
    {
        $this->handlers[$eventClass][] = Closure::fromCallable($handler);
    }

    public function publish(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->storeInOutbox($event);
            foreach ($this->handlers[$event::class] ?? [] as $handler) {
                $handler($event);
            }
        }
    }

    private function storeInOutbox(DomainEvent $event): void
    {
        $this->pdo->prepare('INSERT INTO outbox_events (event_name, payload, occurred_at) VALUES (?, ?, ?)')
            ->execute([$event->eventName(), json_encode($event->payload(), JSON_THROW_ON_ERROR), $event->occurredAt()->format('c')]);
    }
}
