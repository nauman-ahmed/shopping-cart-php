<?php

declare(strict_types=1);

namespace App\Ordering\Infrastructure;

use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderItem;
use App\Ordering\Domain\OrderRepository;
use App\Ordering\Domain\OrderStatus;
use App\Shared\Domain\ConcurrencyConflict;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\Money;
use App\Shared\Domain\OrderId;
use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;
use App\Shared\Domain\Totals;
use App\Shared\Infrastructure\IdSequence;
use App\Shared\Infrastructure\VersionTracker;
use DateTimeImmutable;
use PDO;

final class PdoOrderRepository implements OrderRepository
{
    private readonly VersionTracker $versions;

    public function __construct(
        private readonly PDO $pdo,
        private readonly IdSequence $ids,
    ) {
        $this->versions = new VersionTracker();
    }

    public function nextIdentity(): OrderId
    {
        return new OrderId($this->ids->next('orders'));
    }

    public function find(OrderId $id): ?Order
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $stmt->execute([$id->value]);
        $row = $stmt->fetch();

        return $row ? $this->toOrder($row) : null;
    }

    public function listForCustomer(CustomerId $customerId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
        $stmt->execute([$customerId->value]);

        // N+1 queries (items per order); fine for now, add pagination + a read model later
        return array_map($this->toOrder(...), $stmt->fetchAll());
    }

    public function save(Order $order): void
    {
        $version = $this->versions->versionOf($order);
        $version === null ? $this->insert($order) : $this->update($order, $version);
    }

    private function insert(Order $order): void
    {
        $this->pdo->prepare(
            'INSERT INTO orders (id, user_id, subtotal, shipping, total, status, created_at, version) VALUES (?, ?, ?, ?, ?, ?, ?, 1)',
        )->execute([
            $order->id->value,
            $order->customerId->value,
            $order->totals->subtotal->cents,
            $order->totals->shipping->cents,
            $order->totals->total->cents,
            $order->status()->value,
            $order->createdAt->format('c'),
        ]);

        $insertItem = $this->pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity) VALUES (?, ?, ?, ?, ?)',
        );
        foreach ($order->items() as $item) {
            $insertItem->execute([$order->id->value, $item->productId->value, $item->productName, $item->unitPrice->cents, $item->quantity->value]);
        }
        $this->versions->remember($order, 1);
    }

    /** Items never change after placing, so only the status is updated. */
    private function update(Order $order, int $loadedVersion): void
    {
        $stmt = $this->pdo->prepare('UPDATE orders SET status = ?, version = version + 1 WHERE id = ? AND version = ?');
        $stmt->execute([$order->status()->value, $order->id->value, $loadedVersion]);

        if ($stmt->rowCount() !== 1) {
            throw ConcurrencyConflict::for('Order', $order->id->value);
        }
        $this->versions->remember($order, $loadedVersion + 1);
    }

    /** @param array<string, mixed> $row */
    private function toOrder(array $row): Order
    {
        $stmt = $this->pdo->prepare('SELECT product_id, product_name, unit_price, quantity FROM order_items WHERE order_id = ? ORDER BY id');
        $stmt->execute([$row['id']]);
        $items = array_map(
            static fn (array $i) => new OrderItem(new ProductId($i['product_id']), $i['product_name'], Money::eur($i['unit_price']), new Quantity($i['quantity'])),
            $stmt->fetchAll(),
        );

        $order = Order::reconstitute(
            new OrderId($row['id']),
            new CustomerId($row['user_id']),
            $items,
            Totals::restore(Money::eur($row['subtotal']), Money::eur($row['shipping']), Money::eur($row['total'])),
            OrderStatus::from($row['status']),
            new DateTimeImmutable($row['created_at']),
        );
        $this->versions->remember($order, $row['version']);

        return $order;
    }
}
