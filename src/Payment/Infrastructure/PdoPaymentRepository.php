<?php

declare(strict_types=1);

namespace App\Payment\Infrastructure;

use App\Payment\Domain\Payment;
use App\Payment\Domain\PaymentId;
use App\Payment\Domain\PaymentRepository;
use App\Shared\Infrastructure\IdSequence;
use PDO;

final class PdoPaymentRepository implements PaymentRepository
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly IdSequence $ids,
    ) {
    }

    public function nextIdentity(): PaymentId
    {
        return new PaymentId($this->ids->next('payments'));
    }

    public function add(Payment $payment): void
    {
        $this->pdo->prepare('INSERT INTO payments (id, order_id, amount, status, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([
                $payment->id->value,
                $payment->orderId->value,
                $payment->amount->cents,
                $payment->status->value,
                $payment->createdAt->format('c'),
            ]);
    }
}
