<?php

declare(strict_types=1);

namespace App\Cart\Application;

use App\Cart\Application\Port\ProductCatalog;
use App\Cart\Domain\Cart;
use App\Cart\Domain\CartItemId;
use App\Cart\Domain\CartItemNotFound;
use App\Cart\Domain\CartRepository;
use App\Cart\Domain\ProductNotInCatalog;
use App\Shared\Application\TransactionManager;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;

/**
 * Write side (commands) of the Cart module. Commands change state and return
 * at most an id. To SHOW the result, the controller asks CartQuery afterwards.
 */
final class CartService
{
    public function __construct(
        private readonly CartRepository $carts,
        private readonly ProductCatalog $catalog,
        private readonly TransactionManager $transactions,
    ) {
    }

    /** Make sure the customer has an active cart (GET /cart creates one). */
    public function openCart(CustomerId $customerId): void
    {
        $this->transactions->run(function () use ($customerId): void {
            if ($this->carts->activeCartFor($customerId) === null) {
                $this->carts->save(Cart::open($this->carts->nextIdentity(), $customerId));
            }
        });
    }

    /**
     * @return array{itemId: CartItemId, created: bool}
     */
    public function addItem(CustomerId $customerId, ProductId $productId, Quantity $quantity): array
    {
        return $this->transactions->run(function () use ($customerId, $productId, $quantity): array {
            if (!$this->catalog->exists($productId)) {
                throw new ProductNotInCatalog($productId);
            }
            $cart = $this->carts->activeCartFor($customerId) ?? Cart::open($this->carts->nextIdentity(), $customerId);

            $created = !$cart->contains($productId);
            $item = $cart->addProduct($this->carts->nextItemIdentity(), $productId, $quantity);
            $this->carts->save($cart);

            return ['itemId' => $item->id, 'created' => $created];
        });
    }

    public function changeQuantity(CustomerId $customerId, CartItemId $itemId, Quantity $quantity): void
    {
        $this->transactions->run(function () use ($customerId, $itemId, $quantity): void {
            // loaded BY CUSTOMER: another customer's item is simply not in this cart -> 404
            $cart = $this->carts->activeCartFor($customerId) ?? throw new CartItemNotFound($itemId);
            $cart->changeQuantity($itemId, $quantity);
            $this->carts->save($cart);
        });
    }

    public function removeItem(CustomerId $customerId, CartItemId $itemId): void
    {
        $this->transactions->run(function () use ($customerId, $itemId): void {
            $cart = $this->carts->activeCartFor($customerId);
            if ($cart !== null) {
                $cart->removeItem($itemId);
                $this->carts->save($cart);
            }
        });
    }

    public function clear(CustomerId $customerId): void
    {
        $this->transactions->run(function () use ($customerId): void {
            $cart = $this->carts->activeCartFor($customerId);
            if ($cart !== null) {
                $cart->clear();
                $this->carts->save($cart);
            }
        });
    }
}
