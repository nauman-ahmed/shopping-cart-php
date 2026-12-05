<?php

declare(strict_types=1);

namespace App\Enum;

enum OrderStatus: string
{
    case PendingPayment = 'PENDING_PAYMENT';
    case Confirmed = 'CONFIRMED';
    case Cancelled = 'CANCELLED';
}
