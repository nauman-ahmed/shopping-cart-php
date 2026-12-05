<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * Aggregates RECORD events while they change. They do not send them:
 * the application service takes them out with releaseEvents() after saving
 * and hands them to the event bus. So the domain stays free of any infrastructure.
 */
abstract class AggregateRoot
{
    /** @var list<DomainEvent> */
    private array $recordedEvents = [];

    protected function recordThat(DomainEvent $event): void
    {
        $this->recordedEvents[] = $event;
    }

    /** @return list<DomainEvent> */
    public function releaseEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }
}
