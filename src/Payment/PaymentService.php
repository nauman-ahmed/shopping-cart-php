<?php

declare(strict_types=1);

namespace App\Payment;

use App\Database\TransactionManager;
use App\Inventory\StockRepository;
use App\Ordering\Order;
use App\Ordering\OrderNotFound;
use App\Ordering\OrderRepository;
use DateTimeImmutable;

final class PaymentService
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly StockRepository $stocks,
        private readonly PaymentRepository $payments,
        private readonly TransactionManager $transactions,
    ) {
    }

    /**
     * FAKE payment provider: the client says whether the payment worked.
     * Still a known smell; replaced by a verified webhook in a later stage.
     *
     * @return array{order: Order, payment: Payment}
     */
    public function pay(int $customerId, int $orderId, bool $succeed): array
    {
        return $this->transactions->run(function () use ($customerId, $orderId, $succeed): array {
            $order = $this->orders->find($orderId);
            if ($order === null || !$order->isOwnedBy($customerId)) {
                throw new OrderNotFound($orderId); // 404, so we don't reveal other customers' orders
            }

            $now = new DateTimeImmutable();
            if ($succeed) {
                $order->confirmPayment(); // state machine: throws if not PENDING_PAYMENT
                $payment = Payment::succeeded($order, $now);
            } else {
                $order->cancel();
                $payment = Payment::failed($order, $now);
            }

            foreach ($order->items() as $item) {
                $stock = $this->stocks->get($item->productId);
                $succeed ? $stock->confirmSale($item->quantity) : $stock->release($item->quantity);
                $this->stocks->save($stock);
            }

            $this->orders->save($order); // version check: a parallel payment loses with 409
            $this->payments->add($payment);

            return ['order' => $order, 'payment' => $payment];
        });
    }
}
