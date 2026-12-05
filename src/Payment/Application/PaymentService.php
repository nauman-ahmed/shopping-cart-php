<?php

declare(strict_types=1);

namespace App\Payment\Application;

use App\Payment\Application\Port\Orders;
use App\Payment\Domain\PayableOrderNotFound;
use App\Payment\Domain\Payment;
use App\Payment\Domain\PaymentRepository;
use App\Shared\Application\TransactionManager;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\OrderId;
use DateTimeImmutable;

final class PaymentService
{
    public function __construct(
        private readonly Orders $orders,
        private readonly PaymentRepository $payments,
        private readonly TransactionManager $transactions,
    ) {
    }

    /**
     * FAKE payment provider: the client says whether the payment worked.
     * Still a known smell; replaced by a verified webhook in stage 5.
     *
     * @return array{payment: Payment, orderStatus: string}
     */
    public function pay(CustomerId $customerId, OrderId $orderId, bool $succeed): array
    {
        return $this->transactions->run(function () use ($customerId, $orderId, $succeed): array {
            $order = $this->orders->find($orderId);
            if ($order === null || !$order->customerId->equals($customerId)) {
                throw new PayableOrderNotFound($orderId); // 404: don't reveal other customers' orders
            }

            $id = $this->payments->nextIdentity();
            $now = new DateTimeImmutable();
            $payment = $succeed
                ? Payment::succeeded($id, $orderId, $order->amount, $now) // amount from the order, never the client
                : Payment::failed($id, $orderId, $order->amount, $now);
            $this->payments->add($payment);

            // Ordering's state machine decides; a second payment throws -> 409 and this rolls back
            $payment->isSuccessful() ? $this->orders->markPaid($orderId) : $this->orders->markPaymentFailed($orderId);

            $updated = $this->orders->find($orderId) ?? throw new PayableOrderNotFound($orderId);

            return ['payment' => $payment, 'orderStatus' => $updated->status];
        });
    }
}
