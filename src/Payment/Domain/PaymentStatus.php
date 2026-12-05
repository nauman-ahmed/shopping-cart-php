<?php

declare(strict_types=1);

namespace App\Payment\Domain;

enum PaymentStatus: string
{
    case Succeeded = 'SUCCEEDED';
    case Failed = 'FAILED';
}
