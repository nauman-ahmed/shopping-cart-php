<?php

declare(strict_types=1);

namespace Tests\Unit\Inventory;

use App\Inventory\InsufficientStock;
use App\Inventory\Stock;
use App\Shared\Quantity;
use LogicException;
use PHPUnit\Framework\TestCase;

final class StockTest extends TestCase
{
    public function testReserveMovesUnitsFromAvailableToReserved(): void
    {
        $stock = new Stock(101, available: 10, reserved: 0, sold: 0, version: 1);

        $stock->reserve(new Quantity(2));

        self::assertSame(8, $stock->available());
        self::assertSame(2, $stock->reserved());
    }

    public function testCannotReserveMoreThanAvailable(): void
    {
        $stock = new Stock(102, available: 1, reserved: 0, sold: 0, version: 1);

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
        $stock = new Stock(101, available: 8, reserved: 2, sold: 0, version: 1);

        $stock->confirmSale(new Quantity(2));

        self::assertSame([8, 0, 2], [$stock->available(), $stock->reserved(), $stock->sold()]);
    }

    public function testReleaseGivesUnitsBack(): void
    {
        $stock = new Stock(101, available: 8, reserved: 2, sold: 0, version: 1);

        $stock->release(new Quantity(2));

        self::assertSame([10, 0, 0], [$stock->available(), $stock->reserved(), $stock->sold()]);
    }

    public function testCannotReleaseMoreThanReserved(): void
    {
        $this->expectException(LogicException::class);
        (new Stock(101, available: 10, reserved: 0, sold: 0, version: 1))->release(new Quantity(1));
    }
}
