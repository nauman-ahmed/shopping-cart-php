<?php

declare(strict_types=1);

namespace App\Cart;

use App\Shared\Money;
use App\Shared\Quantity;
use PDO;

final class PdoCartRepository implements CartRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function activeCartFor(int $customerId): ?Cart
    {
        $stmt = $this->pdo->prepare('SELECT id FROM carts WHERE user_id = ? AND status = ?');
        $stmt->execute([$customerId, CartStatus::Active->value]);
        $cartId = $stmt->fetchColumn();
        if ($cartId === false) {
            return null;
        }

        // join products so every item carries the CURRENT name and price
        $stmt = $this->pdo->prepare(
            'SELECT ci.id, ci.product_id, p.name, p.price, ci.quantity
             FROM cart_items ci
             JOIN products p ON p.id = ci.product_id
             WHERE ci.cart_id = ?
             ORDER BY ci.id',
        );
        $stmt->execute([$cartId]);

        $items = array_map(
            static fn (array $r) => new CartItem($r['id'], $r['product_id'], $r['name'], Money::eur($r['price']), new Quantity($r['quantity'])),
            $stmt->fetchAll(),
        );

        return Cart::reconstitute($cartId, $customerId, CartStatus::Active, $items);
    }

    /**
     * Call inside a transaction: saving a cart is several statements.
     */
    public function save(Cart $cart): void
    {
        $cartId = $cart->id();
        if ($cartId === null) {
            $stmt = $this->pdo->prepare('INSERT INTO carts (user_id, status) VALUES (?, ?)');
            $stmt->execute([$cart->customerId, $cart->status()->value]);
            $cartId = (int) $this->pdo->lastInsertId();
            $cart->assignId($cartId);
        } else {
            $stmt = $this->pdo->prepare('UPDATE carts SET status = ? WHERE id = ?');
            $stmt->execute([$cart->status()->value, $cartId]);
        }

        $this->syncItems($cartId, $cart->items());
    }

    /**
     * Make the cart_items rows match the object:
     * new items -> INSERT, existing items -> UPDATE, items no longer in the cart -> DELETE.
     *
     * @param list<CartItem> $items
     */
    private function syncItems(int $cartId, array $items): void
    {
        $keptIds = [];
        $insert = $this->pdo->prepare('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)');
        $update = $this->pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ? AND cart_id = ?');

        foreach ($items as $item) {
            if ($item->id() === null) {
                $insert->execute([$cartId, $item->productId, $item->quantity()->value]);
                $item->assignId((int) $this->pdo->lastInsertId());
            } else {
                $update->execute([$item->quantity()->value, $item->id(), $cartId]);
            }
            $keptIds[] = $item->id();
        }

        if ($keptIds === []) {
            $this->pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?')->execute([$cartId]);

            return;
        }
        $placeholders = implode(', ', array_fill(0, count($keptIds), '?'));
        $this->pdo
            ->prepare("DELETE FROM cart_items WHERE cart_id = ? AND id NOT IN ($placeholders)")
            ->execute([$cartId, ...$keptIds]);
    }
}
