<?php

declare(strict_types=1);

namespace App\Cart\Domain;

use App\Shared\Domain\AggregateRoot;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;

/**
 * Aggregate root. Invariants:
 *  - a product appears at most once (adding it again raises the quantity)
 *  - every quantity is positive (Quantity value object)
 *  - a checked-out cart can't be changed
 *  - an empty cart can't be checked out
 *
 * Created complete: the id is given from outside (repository->nextIdentity()),
 * so there is no "id = null until saved" state any more.
 */
final class Cart extends AggregateRoot
{
    /** @var array<int, CartItem> keyed by product id */
    private array $items = [];

    private function __construct(
        public readonly CartId $id,
        public readonly CustomerId $customerId,
        private CartStatus $status,
    ) {
    }

    public static function open(CartId $id, CustomerId $customerId): self
    {
        return new self($id, $customerId, CartStatus::Active);
    }

    /** @param list<CartItem> $items */
    public static function reconstitute(CartId $id, CustomerId $customerId, CartStatus $status, array $items): self
    {
        $cart = new self($id, $customerId, $status);
        foreach ($items as $item) {
            $cart->items[$item->productId->value] = $item;
        }

        return $cart;
    }

    /**
     * @param CartItemId $newItemId used only if the product is not in the cart yet
     */
    public function addProduct(CartItemId $newItemId, ProductId $productId, Quantity $quantity): CartItem
    {
        $this->assertActive();

        $existing = $this->items[$productId->value] ?? null;
        if ($existing !== null) {
            $existing->setQuantity($existing->quantity()->add($quantity));

            return $existing;
        }

        return $this->items[$productId->value] = new CartItem($newItemId, $productId, $quantity);
    }

    public function contains(ProductId $productId): bool
    {
        return isset($this->items[$productId->value]);
    }

    public function changeQuantity(CartItemId $itemId, Quantity $quantity): void
    {
        $this->assertActive();
        ($this->findItem($itemId) ?? throw new CartItemNotFound($itemId))->setQuantity($quantity);
    }

    /** Removing an item that isn't there is fine: DELETE stays idempotent. */
    public function removeItem(CartItemId $itemId): void
    {
        $this->assertActive();
        $item = $this->findItem($itemId);
        if ($item !== null) {
            unset($this->items[$item->productId->value]);
        }
    }

    public function clear(): void
    {
        $this->assertActive();
        $this->items = [];
    }

    public function checkOut(): void
    {
        $this->assertActive();
        if ($this->items === []) {
            throw new EmptyCart();
        }
        $this->status = CartStatus::CheckedOut;
    }

    /** @return list<CartItem> */
    public function items(): array
    {
        return array_values($this->items);
    }

    public function status(): CartStatus
    {
        return $this->status;
    }

    private function findItem(CartItemId $itemId): ?CartItem
    {
        foreach ($this->items as $item) {
            if ($item->id->equals($itemId)) {
                return $item;
            }
        }

        return null;
    }

    private function assertActive(): void
    {
        if ($this->status !== CartStatus::Active) {
            throw new CartAlreadyCheckedOut($this->id);
        }
    }
}
