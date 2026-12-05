<?php

declare(strict_types=1);

namespace App\Cart;

use App\Catalog\ProductNotFound;
use App\Catalog\ProductRepository;
use App\Database\TransactionManager;
use App\Shared\Quantity;

/**
 * Application service = the use cases. Each method follows the same recipe:
 *   1. load the aggregate   2. ask it to do something   3. save it
 * all inside one transaction. The RULES live in Cart, not here.
 */
final class CartService
{
    public function __construct(
        private readonly CartRepository $carts,
        private readonly ProductRepository $products,
        private readonly TransactionManager $transactions,
    ) {
    }

    public function getCart(int $customerId): Cart
    {
        return $this->transactions->run(function () use ($customerId): Cart {
            $cart = $this->activeCart($customerId);
            if ($cart->id() === null) {
                $this->carts->save($cart); // so the client gets a cartId
            }

            return $cart;
        });
    }

    /**
     * @return array{item: CartItem, created: bool}
     */
    public function addItem(int $customerId, int $productId, int $quantity): array
    {
        $quantity = new Quantity($quantity); // invalid input fails here, before any DB work

        return $this->transactions->run(function () use ($customerId, $productId, $quantity): array {
            $product = $this->products->find($productId) ?? throw new ProductNotFound($productId);
            $cart = $this->activeCart($customerId);

            $created = !$cart->contains($productId);
            $item = $cart->addProduct($product, $quantity);
            $this->carts->save($cart);

            return ['item' => $item, 'created' => $created];
        });
    }

    public function changeQuantity(int $customerId, int $itemId, int $quantity): CartItem
    {
        $quantity = new Quantity($quantity);

        return $this->transactions->run(function () use ($customerId, $itemId, $quantity): CartItem {
            // the cart is loaded by customer, so another customer's item is simply "not found"
            $cart = $this->carts->activeCartFor($customerId) ?? throw new CartItemNotFound($itemId);
            $item = $cart->changeQuantity($itemId, $quantity);
            $this->carts->save($cart);

            return $item;
        });
    }

    public function removeItem(int $customerId, int $itemId): void
    {
        $this->transactions->run(function () use ($customerId, $itemId): void {
            $cart = $this->carts->activeCartFor($customerId);
            if ($cart !== null) {
                $cart->removeItem($itemId);
                $this->carts->save($cart);
            }
        });
    }

    public function clear(int $customerId): void
    {
        $this->transactions->run(function () use ($customerId): void {
            $cart = $this->carts->activeCartFor($customerId);
            if ($cart !== null) {
                $cart->clear();
                $this->carts->save($cart);
            }
        });
    }

    private function activeCart(int $customerId): Cart
    {
        return $this->carts->activeCartFor($customerId) ?? Cart::open($customerId);
    }
}
