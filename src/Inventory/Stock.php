<?php

declare(strict_types=1);

namespace App\Inventory;

use App\Shared\Quantity;
use LogicException;

/**
 * Aggregate root: the stock of ONE product.
 *
 *   available --reserve()--> reserved --confirmSale()--> sold
 *             <--release()--
 *
 * The rule "never reserve more than is available" lives HERE, in memory.
 * The repository then uses the version number to make sure nobody else changed
 * this stock between our SELECT and our UPDATE (optimistic locking).
 */
final class Stock
{
    public function __construct(
        public readonly int $productId,
        private int $available,
        private int $reserved,
        private int $sold,
        private readonly int $version,
    ) {
    }

    public function reserve(Quantity $quantity): void
    {
        if ($quantity->isGreaterThan($this->available)) {
            throw new InsufficientStock($this->productId, $quantity->value, $this->available);
        }
        $this->available -= $quantity->value;
        $this->reserved += $quantity->value;
    }

    /** Payment failed -> give the units back (compensating action). */
    public function release(Quantity $quantity): void
    {
        $this->assertReserved($quantity);
        $this->reserved -= $quantity->value;
        $this->available += $quantity->value;
    }

    /** Payment succeeded -> the reserved units are now sold. */
    public function confirmSale(Quantity $quantity): void
    {
        $this->assertReserved($quantity);
        $this->reserved -= $quantity->value;
        $this->sold += $quantity->value;
    }

    public function available(): int
    {
        return $this->available;
    }

    public function reserved(): int
    {
        return $this->reserved;
    }

    public function sold(): int
    {
        return $this->sold;
    }

    public function version(): int
    {
        return $this->version;
    }

    private function assertReserved(Quantity $quantity): void
    {
        if ($quantity->isGreaterThan($this->reserved)) {
            throw new LogicException("Product {$this->productId}: cannot take {$quantity->value} from {$this->reserved} reserved");
        }
    }
}
