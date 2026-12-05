<?php

declare(strict_types=1);

namespace App\Inventory\Domain;

use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;
use LogicException;

/**
 * Aggregate root: the stock of ONE product.
 *
 *   available --reserve()--> reserved --confirmSale()--> sold
 *             <--release()--
 *
 * No "version" field: optimistic locking is a storage concern,
 * handled entirely by PdoStockRepository.
 */
final class Stock
{
    public function __construct(
        public readonly ProductId $productId,
        private int $available,
        private int $reserved,
        private int $sold,
    ) {
    }

    public function reserve(Quantity $quantity): void
    {
        if ($quantity->isGreaterThan($this->available)) {
            throw new InsufficientStock($this->productId, $quantity, $this->available);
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

    private function assertReserved(Quantity $quantity): void
    {
        if ($quantity->isGreaterThan($this->reserved)) {
            throw new LogicException("Product {$this->productId->value}: cannot take {$quantity->value} from {$this->reserved} reserved");
        }
    }
}
