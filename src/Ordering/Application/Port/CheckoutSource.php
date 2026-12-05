<?php

declare(strict_types=1);

namespace App\Ordering\Application\Port;

use App\Shared\Domain\CustomerId;

/**
 * Port: "give me what this customer wants to buy, with current prices".
 * Ordering doesn't know WHERE that comes from. Today an adapter reads the Cart module;
 * tomorrow it could be a "buy now" button or another service.
 */
interface CheckoutSource
{
    /** @return list<CheckoutLine> empty list = nothing to buy */
    public function linesFor(CustomerId $customerId): array;
}
