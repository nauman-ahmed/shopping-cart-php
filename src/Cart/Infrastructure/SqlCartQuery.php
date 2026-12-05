<?php

declare(strict_types=1);

namespace App\Cart\Infrastructure;

use App\Cart\Application\Query\CartItemView;
use App\Cart\Application\Query\CartQuery;
use App\Cart\Application\Query\CartView;
use App\Cart\Domain\CartStatus;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\Money;
use PDO;

/**
 * Read model: JOINs with products to show the CURRENT names and prices.
 * The write side (PdoCartRepository) never joins; reads may.
 */
final class SqlCartQuery implements CartQuery
{
    private const string SELECT_ITEMS = '
        SELECT ci.id, ci.product_id, p.name, p.price, ci.quantity
        FROM cart_items ci
        JOIN carts c ON c.id = ci.cart_id
        JOIN products p ON p.id = ci.product_id
        WHERE c.user_id = ? AND c.status = ?';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function activeCartOf(CustomerId $customerId): ?CartView
    {
        $stmt = $this->pdo->prepare('SELECT id FROM carts WHERE user_id = ? AND status = ?');
        $stmt->execute([$customerId->value, CartStatus::Active->value]);
        $cartId = $stmt->fetchColumn();
        if ($cartId === false) {
            return null;
        }

        $stmt = $this->pdo->prepare(self::SELECT_ITEMS . ' ORDER BY ci.id');
        $stmt->execute([$customerId->value, CartStatus::Active->value]);

        return new CartView($cartId, array_map(self::toView(...), $stmt->fetchAll()));
    }

    public function itemOf(CustomerId $customerId, int $itemId): ?CartItemView
    {
        $stmt = $this->pdo->prepare(self::SELECT_ITEMS . ' AND ci.id = ?');
        $stmt->execute([$customerId->value, CartStatus::Active->value, $itemId]);
        $row = $stmt->fetch();

        return $row ? self::toView($row) : null;
    }

    /** @param array{id: int, product_id: int, name: string, price: int, quantity: int} $r */
    private static function toView(array $r): CartItemView
    {
        return new CartItemView($r['id'], $r['product_id'], $r['name'], $r['quantity'], Money::eur($r['price']));
    }
}
