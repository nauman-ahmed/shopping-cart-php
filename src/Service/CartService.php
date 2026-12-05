<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\BadRequestException;
use App\Exception\NotFoundException;
use App\Repository\CartRepository;
use App\Repository\ProductRepository;

/**
 * Cart rules. Knows nothing about HTTP or JSON: it takes plain values
 * and returns plain arrays (money in cents).
 */
final class CartService
{
    public function __construct(
        private readonly CartRepository $carts,
        private readonly ProductRepository $products,
        private readonly PriceCalculator $prices,
    ) {
    }

    /**
     * @return array{cartId: int, items: list<array{id: int, product_id: int, name: string, price: int, quantity: int}>, totals: array{subtotal: int, shipping: int, total: int}}
     */
    public function getCart(int $userId): array
    {
        $cartId = $this->activeCartId($userId);
        $items = $this->carts->items($cartId);

        return ['cartId' => $cartId, 'items' => $items, 'totals' => $this->prices->totals($items)];
    }

    /**
     * Adds a product. If it is already in the cart, the quantity goes up instead
     * of creating a second row.
     *
     * @return array{item: array{id: int, product_id: int, name: string, price: int, quantity: int}, created: bool}
     */
    public function addItem(int $userId, int $productId, int $quantity): array
    {
        $this->assertPositive($quantity);
        if ($this->products->find($productId) === null) {
            throw NotFoundException::product($productId);
        }

        $cartId = $this->activeCartId($userId);
        $existing = $this->carts->findItemByProduct($cartId, $productId);

        if ($existing !== null) {
            $this->carts->updateQuantity($existing['id'], $existing['quantity'] + $quantity);
            $created = false;
        } else {
            $this->carts->addItem($cartId, $productId, $quantity);
            $created = true;
        }

        return ['item' => $this->carts->findItemByProduct($cartId, $productId), 'created' => $created];
    }

    /**
     * Sets an ABSOLUTE quantity (idempotent: sending it twice gives the same result).
     *
     * @return array{id: int, product_id: int, name: string, price: int, quantity: int}
     */
    public function changeQuantity(int $userId, int $itemId, int $quantity): array
    {
        $this->assertPositive($quantity);
        $item = $this->carts->findItemForUser($itemId, $userId) ?? throw NotFoundException::cartItem($itemId);

        $this->carts->updateQuantity($itemId, $quantity);

        return array_merge($item, ['quantity' => $quantity]);
    }

    /** Deleting something that is not there (or not yours) is a silent no-op: DELETE is idempotent. */
    public function removeItem(int $userId, int $itemId): void
    {
        $this->carts->deleteItemForUser($itemId, $userId);
    }

    public function clear(int $userId): void
    {
        $cartId = $this->carts->findActiveCartId($userId);
        if ($cartId !== null) {
            $this->carts->clear($cartId);
        }
    }

    private function activeCartId(int $userId): int
    {
        return $this->carts->findActiveCartId($userId) ?? $this->carts->createCart($userId);
    }

    private function assertPositive(int $quantity): void
    {
        if ($quantity <= 0) {
            throw BadRequestException::invalidInput('quantity must be positive');
        }
    }
}
