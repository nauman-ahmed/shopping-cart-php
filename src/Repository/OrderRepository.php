<?php

declare(strict_types=1);

namespace App\Repository;

use App\Enum\OrderStatus;
use PDO;

/**
 * @phpstan-type OrderRow array{id: int, user_id: int, subtotal: int, shipping: int, total: int, status: string, created_at: string}
 * @phpstan-type OrderItemRow array{product_id: int, product_name: string, unit_price: int, quantity: int}
 */
final class OrderRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @param array{subtotal: int, shipping: int, total: int} $totals */
    public function create(int $userId, array $totals, OrderStatus $status): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO orders (user_id, subtotal, shipping, total, status, created_at) VALUES (?, ?, ?, ?, ?, ?)',
        );
        $stmt->execute([$userId, $totals['subtotal'], $totals['shipping'], $totals['total'], $status->value, date('c')]);

        return (int) $this->pdo->lastInsertId();
    }

    /** Copies name + price into the order: the price snapshot. */
    public function addItem(int $orderId, int $productId, string $productName, int $unitPrice, int $quantity): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity) VALUES (?, ?, ?, ?, ?)',
        );
        $stmt->execute([$orderId, $productId, $productName, $unitPrice, $quantity]);
    }

    /** @return OrderRow|null */
    public function find(int $orderId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $stmt->execute([$orderId]);

        return $stmt->fetch() ?: null;
    }

    /** @return list<array{id: int, total: int, status: string, created_at: string}> */
    public function listForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT id, total, status, created_at FROM orders WHERE user_id = ? ORDER BY id DESC');
        $stmt->execute([$userId]);

        return $stmt->fetchAll();
    }

    /** @return list<OrderItemRow> */
    public function items(int $orderId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT product_id, product_name, unit_price, quantity FROM order_items WHERE order_id = ? ORDER BY id',
        );
        $stmt->execute([$orderId]);

        return $stmt->fetchAll();
    }

    /**
     * Only changes the status if it is still $from (compare-and-set).
     * Two parallel payment requests cannot both move PENDING_PAYMENT -> CONFIRMED.
     *
     * @return bool false = the order was not in status $from anymore
     */
    public function changeStatus(int $orderId, OrderStatus $from, OrderStatus $to): bool
    {
        $stmt = $this->pdo->prepare('UPDATE orders SET status = ? WHERE id = ? AND status = ?');
        $stmt->execute([$to->value, $orderId, $from->value]);

        return $stmt->rowCount() === 1;
    }
}
