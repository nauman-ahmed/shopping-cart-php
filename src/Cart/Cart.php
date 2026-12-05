<?php

declare(strict_types=1);

namespace App\Cart;

use App\Catalog\Product;
use App\Shared\Quantity;
use App\Shared\Totals;
use LogicException;

/**
 * Aggregate root. The Cart and its CartItems are one unit:
 * they are loaded together, changed together and saved together.
 *
 * Rules (invariants) the Cart guarantees itself:
 *  - a product appears at most once (adding it again raises the quantity)
 *  - every quantity is positive (thanks to the Quantity value object)
 *  - a checked-out cart can't be changed
 *  - an empty cart can't be checked out
 */
final class Cart
{
    /** @var array<int, CartItem> keyed by product id -> "one product once" is built into the data structure */
    private array $items = [];

    private function __construct(
        private ?int $id,
        public readonly int $customerId,
        private CartStatus $status,
    ) {
    }

    /** A brand-new, empty cart (not saved yet). */
    public static function open(int $customerId): self
    {
        return new self(null, $customerId, CartStatus::Active);
    }

    /**
     * Rebuild a cart that already exists in the database. Only repositories call this.
     *
     * @param list<CartItem> $items
     */
    public static function reconstitute(int $id, int $customerId, CartStatus $status, array $items): self
    {
        $cart = new self($id, $customerId, $status);
        foreach ($items as $item) {
            $cart->items[$item->productId] = $item;
        }

        return $cart;
    }

    public function addProduct(Product $product, Quantity $quantity): CartItem
    {
        $this->assertActive();

        $existing = $this->items[$product->id] ?? null;
        if ($existing !== null) {
            $existing->setQuantity($existing->quantity()->add($quantity));

            return $existing;
        }

        return $this->items[$product->id] = new CartItem(null, $product->id, $product->name, $product->price, $quantity);
    }

    public function contains(int $productId): bool
    {
        return isset($this->items[$productId]);
    }

    public function changeQuantity(int $itemId, Quantity $quantity): CartItem
    {
        $this->assertActive();
        $item = $this->findItem($itemId) ?? throw new CartItemNotFound($itemId);
        $item->setQuantity($quantity);

        return $item;
    }

    /** Removing an item that isn't there is fine: DELETE stays idempotent. */
    public function removeItem(int $itemId): void
    {
        $this->assertActive();
        $item = $this->findItem($itemId);
        if ($item !== null) {
            unset($this->items[$item->productId]);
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

    public function totals(): Totals
    {
        return Totals::forLines(array_map(static fn (CartItem $i) => $i->lineTotal(), $this->items()));
    }

    /** @return list<CartItem> */
    public function items(): array
    {
        return array_values($this->items);
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function status(): CartStatus
    {
        return $this->status;
    }

    /** @internal only the repository may call this, right after INSERT */
    public function assignId(int $id): void
    {
        if ($this->id !== null) {
            throw new LogicException('Cart already has an id');
        }
        $this->id = $id;
    }

    private function findItem(int $itemId): ?CartItem
    {
        foreach ($this->items as $item) {
            if ($item->id() === $itemId) {
                return $item;
            }
        }

        return null;
    }

    private function assertActive(): void
    {
        if ($this->status !== CartStatus::Active) {
            throw new LogicException('A checked-out cart cannot be changed');
        }
    }
}
