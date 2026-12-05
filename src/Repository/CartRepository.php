<?php

declare(strict_types=1);

namespace App\Repository;

use App\Enum\CartStatus;
use PDO;

/**
 * A cart item row, joined with its product:
 * @phpstan-type CartItemRow array{id: int, product_id: int, name: string, price: int, quantity: int}
 */
final class CartRepository
{
    private const string ITEM_COLUMNS = 'ci.id, ci.product_id, p.name, p.price, ci.quantity';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findActiveCartId(int $userId): ?int
    {
        $stmt = $this->pdo->prepare('SELECT id FROM carts WHERE user_id = ? AND status = ?');
        $stmt->execute([$userId, CartStatus::Active->value]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : $id;
    }

    public function createCart(int $userId): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO carts (user_id, status) VALUES (?, ?)');
        $stmt->execute([$userId, CartStatus::Active->value]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return list<CartItemRow> */
    public function items(int $cartId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::ITEM_COLUMNS . '
             FROM cart_items ci
             JOIN products p ON p.id = ci.product_id
             WHERE ci.cart_id = ?
             ORDER BY ci.id',
        );
        $stmt->execute([$cartId]);

        return $stmt->fetchAll();
    }

    /** @return CartItemRow|null */
    public function findItemByProduct(int $cartId, int $productId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::ITEM_COLUMNS . '
             FROM cart_items ci
             JOIN products p ON p.id = ci.product_id
             WHERE ci.cart_id = ? AND ci.product_id = ?',
        );
        $stmt->execute([$cartId, $productId]);

        return $stmt->fetch() ?: null;
    }

    /**
     * Ownership check is part of the query: the item is only found
     * if it sits in THIS user's active cart.
     *
     * @return CartItemRow|null
     */
    public function findItemForUser(int $itemId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::ITEM_COLUMNS . '
             FROM cart_items ci
             JOIN products p ON p.id = ci.product_id
             JOIN carts c ON c.id = ci.cart_id
             WHERE ci.id = ? AND c.user_id = ? AND c.status = ?',
        );
        $stmt->execute([$itemId, $userId, CartStatus::Active->value]);

        return $stmt->fetch() ?: null;
    }

    public function addItem(int $cartId, int $productId, int $quantity): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)');
        $stmt->execute([$cartId, $productId, $quantity]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateQuantity(int $itemId, int $quantity): void
    {
        $stmt = $this->pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
        $stmt->execute([$quantity, $itemId]);
    }

    public function deleteItemForUser(int $itemId, int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM cart_items
             WHERE id = ?
               AND cart_id IN (SELECT id FROM carts WHERE user_id = ? AND status = ?)',
        );
        $stmt->execute([$itemId, $userId, CartStatus::Active->value]);
    }

    public function clear(int $cartId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?');
        $stmt->execute([$cartId]);
    }

    public function markCheckedOut(int $cartId): void
    {
        $stmt = $this->pdo->prepare('UPDATE carts SET status = ? WHERE id = ?');
        $stmt->execute([CartStatus::CheckedOut->value, $cartId]);
    }
}
