<?php

declare(strict_types=1);

namespace App\Payment;

interface PaymentRepository
{
    public function add(Payment $payment): void;
}
