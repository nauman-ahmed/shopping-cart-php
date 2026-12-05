<?php

declare(strict_types=1);

namespace App\Ordering;

use App\Cart\CartRepository;
use App\Cart\EmptyCart;
use App\Database\TransactionManager;
use App\Inventory\StockRepository;
use DateTimeImmutable;

/**
 * Use case: turn the active cart into a PENDING_PAYMENT order.
 *
 * Notice how little logic is here: every rule is inside an aggregate.
 *   Cart::checkOut()   -> "empty cart can't check out"
 *   Stock::reserve()   -> "not more than available"
 *   Order::place()     -> price snapshot + totals
 * The service only coordinates them inside one transaction.
 *
 * Trade-off: this changes THREE aggregates (Cart, Stock, Order) in one transaction.
 * Strict DDD prefers one aggregate per transaction (+ domain events). In a single
 * database, one transaction is simpler and safe; we revisit this in stage 4.
 */
final class CheckoutService
{
    public function __construct(
        private readonly CartRepository $carts,
        private readonly StockRepository $stocks,
        private readonly OrderRepository $orders,
        private readonly TransactionManager $transactions,
    ) {
    }

    public function checkout(int $customerId): Order
    {
        return $this->transactions->run(function () use ($customerId): Order {
            $cart = $this->carts->activeCartFor($customerId) ?? throw new EmptyCart();
            $cart->checkOut();

            foreach ($cart->items() as $item) {
                $stock = $this->stocks->get($item->productId);
                $stock->reserve($item->quantity()); // throws InsufficientStock -> whole transaction rolls back
                $this->stocks->save($stock);
            }

            $order = Order::place($customerId, array_map(OrderItem::snapshotOf(...), $cart->items()), new DateTimeImmutable());
            $this->orders->save($order);
            $this->carts->save($cart);

            return $order;
        });
    }
}
