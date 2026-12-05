<?php

declare(strict_types=1);

namespace App\Payment\Application\Port;

use App\Shared\Domain\OrderId;

/**
 * Port: everything Payment needs from the ordering side, in Payment's own words.
 */
interface Orders
{
    public function find(OrderId $orderId): ?PayableOrder;

    public function markPaid(OrderId $orderId): void;

    public function markPaymentFailed(OrderId $orderId): void;
}
