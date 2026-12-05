<?php

declare(strict_types=1);

namespace App\Service;

use App\Database\TransactionManager;
use App\Enum\OrderStatus;
use App\Exception\BadRequestException;
use App\Exception\ConflictException;
use App\Repository\CartRepository;
use App\Repository\InventoryRepository;
use App\Repository\OrderRepository;

final class CheckoutService
{
    public function __construct(
        private readonly CartRepository $carts,
        private readonly InventoryRepository $inventory,
        private readonly OrderRepository $orders,
        private readonly PriceCalculator $prices,
        private readonly TransactionManager $transactions,
    ) {
    }

    /**
     * Turns the active cart into a PENDING_PAYMENT order.
     * Everything happens in ONE transaction: if any product is out of stock,
     * the exception rolls back the reservations already made for the other products.
     *
     * @return array{orderId: int, status: OrderStatus, total: int}
     */
    public function checkout(int $userId): array
    {
        return $this->transactions->run(function () use ($userId): array {
            $cartId = $this->carts->findActiveCartId($userId);
            $items = $cartId === null ? [] : $this->carts->items($cartId);
            if ($cartId === null || $items === []) {
                throw BadRequestException::emptyCart();
            }

            // 1. reserve stock (atomic per product)
            foreach ($items as $item) {
                if (!$this->inventory->reserve($item['product_id'], $item['quantity'])) {
                    throw ConflictException::insufficientStock(
                        $item['product_id'],
                        $item['quantity'],
                        $this->inventory->available($item['product_id']),
                    );
                }
            }

            // 2. create the order with server-side prices (never trust the client)
            $totals = $this->prices->totals($items);
            $orderId = $this->orders->create($userId, $totals, OrderStatus::PendingPayment);
            foreach ($items as $item) {
                $this->orders->addItem($orderId, $item['product_id'], $item['name'], $item['price'], $item['quantity']);
            }

            // 3. the cart is done; the next GET /cart creates a fresh one
            $this->carts->markCheckedOut($cartId);

            return ['orderId' => $orderId, 'status' => OrderStatus::PendingPayment, 'total' => $totals['total']];
        });
    }
}
