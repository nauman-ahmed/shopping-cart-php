<?php

declare(strict_types=1);

namespace App\Payment\Domain;

interface PaymentRepository
{
    public function nextIdentity(): PaymentId;

    public function add(Payment $payment): void;
}
