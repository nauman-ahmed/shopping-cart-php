<?php

declare(strict_types=1);

namespace App\Shared\Application;

use App\Shared\Domain\DomainEvent;

/**
 * Port: hand events to whoever is interested. The publisher doesn't know the handlers.
 */
interface EventBus
{
    public function publish(DomainEvent ...$events): void;
}
