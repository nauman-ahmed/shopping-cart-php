<?php

declare(strict_types=1);

namespace App\Ordering;

use App\Shared\ConcurrencyConflict;
use App\Shared\Money;
use App\Shared\Quantity;
use App\Shared\Totals;
use DateTimeImmutable;
use PDO;

final class PdoOrderRepository implements OrderRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function find(int $orderId): ?Order
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $stmt->execute([$orderId]);
        $row = $stmt->fetch();

        return $row ? $this->toOrder($row) : null;
    }

    public function listForCustomer(int $customerId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
        $stmt->execute([$customerId]);

        // simple but N+1 queries (one per order for its items); fine for now, add pagination later
        return array_map($this->toOrder(...), $stmt->fetchAll());
    }

    public function save(Order $order): void
    {
        $order->id() === null ? $this->insert($order) : $this->update($order);
    }

    private function insert(Order $order): void
    {
        $this->pdo->prepare(
            'INSERT INTO orders (user_id, subtotal, shipping, total, status, created_at, version) VALUES (?, ?, ?, ?, ?, ?, ?)',
        )->execute([
            $order->customerId,
            $order->totals->subtotal->cents,
            $order->totals->shipping->cents,
            $order->totals->total->cents,
            $order->status()->value,
            $order->createdAt->format('c'),
            $order->version(),
        ]);
        $order->assignId((int) $this->pdo->lastInsertId());

        $insertItem = $this->pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity) VALUES (?, ?, ?, ?, ?)',
        );
        foreach ($order->items() as $item) {
            $insertItem->execute([$order->id(), $item->productId, $item->productName, $item->unitPrice->cents, $item->quantity->value]);
        }
    }

    /** Items never change after placing, so only the status is updated. Optimistic locking via version. */
    private function update(Order $order): void
    {
        $stmt = $this->pdo->prepare('UPDATE orders SET status = ?, version = version + 1 WHERE id = ? AND version = ?');
        $stmt->execute([$order->status()->value, $order->id(), $order->version()]);

        if ($stmt->rowCount() !== 1) {
            throw ConcurrencyConflict::for('Order', (int) $order->id());
        }
    }

    /** @param array<string, mixed> $row */
    private function toOrder(array $row): Order
    {
        $stmt = $this->pdo->prepare(
            'SELECT product_id, product_name, unit_price, quantity FROM order_items WHERE order_id = ? ORDER BY id',
        );
        $stmt->execute([$row['id']]);
        $items = array_map(
            static fn (array $i) => new OrderItem($i['product_id'], $i['product_name'], Money::eur($i['unit_price']), new Quantity($i['quantity'])),
            $stmt->fetchAll(),
        );

        return Order::reconstitute(
            $row['id'],
            $row['user_id'],
            $items,
            Totals::restore(Money::eur($row['subtotal']), Money::eur($row['shipping']), Money::eur($row['total'])),
            OrderStatus::from($row['status']),
            new DateTimeImmutable($row['created_at']),
            $row['version'],
        );
    }
}
