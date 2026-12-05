<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure;

use App\Shared\Application\EventBus;
use App\Shared\Domain\DomainEvent;
use PDO;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Adapter: our EventBus port, implemented with Symfony Messenger.
 * The Application layer still only knows the EventBus interface.
 *
 * 1. Transactional outbox: store the event in the SAME transaction as the change.
 * 2. Dispatch it on the "event.bus". With no transport configured, Messenger calls
 *    the handlers right away (synchronously), inside the current transaction.
 */
final class MessengerEventBus implements EventBus
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly MessageBusInterface $eventBus, // named autowiring: the bus called "event.bus"
    ) {
    }

    public function publish(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->storeInOutbox($event);
            try {
                $this->eventBus->dispatch($event);
            } catch (HandlerFailedException $e) {
                // Messenger wraps handler errors. Unwrap, so e.g. InsufficientStock
                // still reaches the ExceptionListener and becomes a 409.
                throw $e->getPrevious() ?? $e;
            }
        }
    }

    private function storeInOutbox(DomainEvent $event): void
    {
        $this->pdo->prepare('INSERT INTO outbox_events (event_name, payload, occurred_at) VALUES (?, ?, ?)')
            ->execute([$event->eventName(), json_encode($event->payload(), JSON_THROW_ON_ERROR), $event->occurredAt()->format('c')]);
    }
}
