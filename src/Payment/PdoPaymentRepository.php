<?php

declare(strict_types=1);

namespace App\Payment;

use PDO;

final class PdoPaymentRepository implements PaymentRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function add(Payment $payment): void
    {
        $this->pdo->prepare('INSERT INTO payments (order_id, amount, status, created_at) VALUES (?, ?, ?, ?)')
            ->execute([$payment->orderId, $payment->amount->cents, $payment->status->value, $payment->createdAt->format('c')]);
    }
}
