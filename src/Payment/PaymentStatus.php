<?php

declare(strict_types=1);

namespace App\Payment;

enum PaymentStatus: string
{
    case Succeeded = 'SUCCEEDED';
    case Failed = 'FAILED';
}
