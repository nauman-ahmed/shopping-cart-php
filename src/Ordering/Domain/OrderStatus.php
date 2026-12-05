<?php

declare(strict_types=1);

namespace App\Ordering\Domain;

/**
 * The order lifecycle as a state machine:
 *
 *   PENDING_PAYMENT --> CONFIRMED
 *          |
 *          +-------> CANCELLED
 *
 * CONFIRMED and CANCELLED are final: nothing can follow them.
 */
enum OrderStatus: string
{
    case PendingPayment = 'PENDING_PAYMENT';
    case Confirmed = 'CONFIRMED';
    case Cancelled = 'CANCELLED';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::PendingPayment => $next === self::Confirmed || $next === self::Cancelled,
            self::Confirmed, self::Cancelled => false,
        };
    }
}
