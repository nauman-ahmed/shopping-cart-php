<?php

declare(strict_types=1);

namespace Tests\Unit\Inventory;

use App\Inventory\Domain\InsufficientStock;
use App\Inventory\Domain\Stock;
use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;
use LogicException;
use PHPUnit\Framework\TestCase;

final class StockTest extends TestCase
{
    private function stock(int $available, int $reserved = 0): Stock
    {
        return new Stock(new ProductId(102), $available, $reserved, 0);
    }

    public function testReserveMovesUnitsFromAvailableToReserved(): void
    {
        $stock = $this->stock(available: 10);

        $stock->reserve(new Quantity(2));

        self::assertSame([8, 2], [$stock->available(), $stock->reserved()]);
    }

    public function testCannotReserveMoreThanAvailable(): void
    {
        $stock = $this->stock(available: 1);

        try {
            $stock->reserve(new Quantity(2));
            self::fail('Expected InsufficientStock');
        } catch (InsufficientStock $e) {
            self::assertSame(['productId' => 102, 'requestedQuantity' => 2, 'availableQuantity' => 1], $e->context());
        }
        self::assertSame(1, $stock->available()); // unchanged
    }

    public function testConfirmSaleMovesReservedToSold(): void
    {
        $stock = $this->stock(available: 8, reserved: 2);

        $stock->confirmSale(new Quantity(2));

        self::assertSame([8, 0, 2], [$stock->available(), $stock->reserved(), $stock->sold()]);
    }

    public function testReleaseGivesUnitsBack(): void
    {
        $stock = $this->stock(available: 8, reserved: 2);

        $stock->release(new Quantity(2));

        self::assertSame([10, 0, 0], [$stock->available(), $stock->reserved(), $stock->sold()]);
    }

    public function testCannotReleaseMoreThanReserved(): void
    {
        $this->expectException(LogicException::class);
        $this->stock(available: 10)->release(new Quantity(1));
    }
}
