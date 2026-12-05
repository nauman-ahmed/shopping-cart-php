<?php

declare(strict_types=1);

namespace App\Service;

use App\Database\TransactionManager;
use App\Enum\OrderStatus;
use App\Enum\PaymentStatus;
use App\Exception\ConflictException;
use App\Exception\NotFoundException;
use App\Repository\InventoryRepository;
use App\Repository\OrderRepository;
use App\Repository\PaymentRepository;

final class PaymentService
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly PaymentRepository $payments,
        private readonly InventoryRepository $inventory,
        private readonly TransactionManager $transactions,
    ) {
    }

    /**
     * FAKE payment provider: the client says whether the payment worked.
     * Still a known smell; replaced by a verified webhook in a later stage.
     *
     * @return array{orderId: int, paymentStatus: PaymentStatus, orderStatus: OrderStatus}
     */
    public function pay(int $userId, int $orderId, bool $succeed): array
    {
        return $this->transactions->run(function () use ($userId, $orderId, $succeed): array {
            $order = $this->orders->find($orderId);
            if ($order === null || $order['user_id'] !== $userId) {
                throw NotFoundException::order($orderId); // 404, so we don't reveal other users' orders
            }

            $newStatus = $succeed ? OrderStatus::Confirmed : OrderStatus::Cancelled;
            if (!$this->orders->changeStatus($orderId, OrderStatus::PendingPayment, $newStatus)) {
                throw ConflictException::invalidOrderState(OrderStatus::from($order['status']));
            }

            $paymentStatus = $succeed ? PaymentStatus::Succeeded : PaymentStatus::Failed;
            $this->payments->create($orderId, $order['total'], $paymentStatus);

            foreach ($this->orders->items($orderId) as $item) {
                if ($succeed) {
                    $this->inventory->confirmSale($item['product_id'], $item['quantity']); // reserved -> sold
                } else {
                    $this->inventory->release($item['product_id'], $item['quantity']);     // compensating action
                }
            }

            return ['orderId' => $orderId, 'paymentStatus' => $paymentStatus, 'orderStatus' => $newStatus];
        });
    }
}
