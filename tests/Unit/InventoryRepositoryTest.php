<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Database;
use App\Database\TransactionManager;
use App\Repository\InventoryRepository;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Uses a real in-memory SQLite database (fast, thrown away after each test),
 * because the important logic here IS the SQL.
 */
final class InventoryRepositoryTest extends TestCase
{
    private const int LAPTOP = 102; // 1 in stock

    private PDO $pdo;
    private InventoryRepository $inventory;

    protected function setUp(): void
    {
        $this->pdo = Database::connect(':memory:');
        $this->inventory = new InventoryRepository($this->pdo);
    }

    public function testOnlyOneOfTwoCustomersGetsTheLastLaptop(): void
    {
        self::assertTrue($this->inventory->reserve(self::LAPTOP, 1));  // customer A
        self::assertFalse($this->inventory->reserve(self::LAPTOP, 1)); // customer B
        self::assertSame(0, $this->inventory->available(self::LAPTOP));
    }

    public function testFailedReserveChangesNothing(): void
    {
        self::assertFalse($this->inventory->reserve(self::LAPTOP, 5));
        self::assertSame(1, $this->inventory->available(self::LAPTOP));
    }

    public function testReleaseGivesStockBack(): void
    {
        $this->inventory->reserve(self::LAPTOP, 1);
        $this->inventory->release(self::LAPTOP, 1);

        self::assertSame(1, $this->inventory->available(self::LAPTOP));
    }

    public function testTransactionRollsBackReservationOnError(): void
    {
        $transactions = new TransactionManager($this->pdo);

        try {
            $transactions->run(function (): void {
                $this->inventory->reserve(self::LAPTOP, 1);
                throw new RuntimeException('something failed after the reservation');
            });
            self::fail('Exception was swallowed');
        } catch (RuntimeException) {
            // expected
        }

        self::assertSame(1, $this->inventory->available(self::LAPTOP));
    }
}
