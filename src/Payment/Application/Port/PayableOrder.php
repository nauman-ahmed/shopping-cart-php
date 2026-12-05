<?php

declare(strict_types=1);

namespace App\Payment\Application\Port;

use App\Shared\Domain\CustomerId;
use App\Shared\Domain\Money;
use App\Shared\Domain\OrderId;

/**
 * What Payment needs to know about an order. Nothing more.
 */
final readonly class PayableOrder
{
    public function __construct(
        public OrderId $orderId,
        public CustomerId $customerId,
        public Money $amount,
        public string $status,
    ) {
    }
}
