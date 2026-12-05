<?php

declare(strict_types=1);

namespace App\Cart\Infrastructure;

use App\Cart\Domain\Cart;
use App\Cart\Domain\CartId;
use App\Cart\Domain\CartItem;
use App\Cart\Domain\CartItemId;
use App\Cart\Domain\CartRepository;
use App\Cart\Domain\CartStatus;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;
use App\Shared\Infrastructure\IdSequence;
use PDO;

final class PdoCartRepository implements CartRepository
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly IdSequence $ids,
    ) {
    }

    public function nextIdentity(): CartId
    {
        return new CartId($this->ids->next('carts'));
    }

    public function nextItemIdentity(): CartItemId
    {
        return new CartItemId($this->ids->next('cart_items'));
    }

    public function activeCartFor(CustomerId $customerId): ?Cart
    {
        $stmt = $this->pdo->prepare('SELECT id FROM carts WHERE user_id = ? AND status = ?');
        $stmt->execute([$customerId->value, CartStatus::Active->value]);
        $cartId = $stmt->fetchColumn();
        if ($cartId === false) {
            return null;
        }

        // only this module's own tables: no JOIN with products
        $stmt = $this->pdo->prepare('SELECT id, product_id, quantity FROM cart_items WHERE cart_id = ? ORDER BY id');
        $stmt->execute([$cartId]);
        $items = array_map(
            static fn (array $r) => new CartItem(new CartItemId($r['id']), new ProductId($r['product_id']), new Quantity($r['quantity'])),
            $stmt->fetchAll(),
        );

        return Cart::reconstitute(new CartId($cartId), $customerId, CartStatus::Active, $items);
    }

    /**
     * Upsert the cart, then make cart_items match the object.
     * Call inside a transaction: these are several statements.
     */
    public function save(Cart $cart): void
    {
        $this->pdo->prepare(
            'INSERT INTO carts (id, user_id, status) VALUES (?, ?, ?)
             ON CONFLICT (id) DO UPDATE SET status = excluded.status',
        )->execute([$cart->id->value, $cart->customerId->value, $cart->status()->value]);

        $upsertItem = $this->pdo->prepare(
            'INSERT INTO cart_items (id, cart_id, product_id, quantity) VALUES (?, ?, ?, ?)
             ON CONFLICT (id) DO UPDATE SET quantity = excluded.quantity',
        );
        $keptIds = [];
        foreach ($cart->items() as $item) {
            $upsertItem->execute([$item->id->value, $cart->id->value, $item->productId->value, $item->quantity()->value]);
            $keptIds[] = $item->id->value;
        }

        // delete rows for items that are no longer in the cart
        // (careful: "id NOT IN (NULL)" is never true in SQL, so an empty cart needs its own query)
        if ($keptIds === []) {
            $this->pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?')->execute([$cart->id->value]);

            return;
        }
        $placeholders = implode(', ', array_fill(0, count($keptIds), '?'));
        $this->pdo
            ->prepare("DELETE FROM cart_items WHERE cart_id = ? AND id NOT IN ($placeholders)")
            ->execute([$cart->id->value, ...$keptIds]);
    }
}
