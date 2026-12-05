<?php

declare(strict_types=1);

namespace Tests\Unit\Persistence;

use App\Cart\Cart;
use App\Cart\PdoCartRepository;
use App\Catalog\Product;
use App\Database\Database;
use App\Database\TransactionManager;
use App\Inventory\PdoStockRepository;
use App\Shared\ConcurrencyConflict;
use App\Shared\Money;
use App\Shared\Quantity;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Repository tests use a real in-memory SQLite database,
 * because the thing we test here IS the SQL.
 */
final class PdoRepositoriesTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = Database::connect(':memory:');
    }

    public function testOptimisticLockingStopsSecondBuyerOfLastLaptop(): void
    {
        $stocks = new PdoStockRepository($this->pdo);

        // two requests load the SAME stock (version 1) at the same time
        $customerA = $stocks->get(102);
        $customerB = $stocks->get(102);
        $customerA->reserve(new Quantity(1));
        $customerB->reserve(new Quantity(1)); // in memory both think 1 is available

        $stocks->save($customerA); // version 1 -> 2

        $this->expectException(ConcurrencyConflict::class);
        $stocks->save($customerB); // still says version 1 -> refused
    }

    public function testCartRoundTripKeepsItemIdsAndDeletesRemovedItems(): void
    {
        $carts = new PdoCartRepository($this->pdo);
        $cart = Cart::open(25);
        $mouseItem = $cart->addProduct(new Product(101, 'Wireless Mouse', Money::eur(2500)), new Quantity(2));
        $laptopItem = $cart->addProduct(new Product(102, 'Laptop', Money::eur(99900)), new Quantity(1));
        $carts->save($cart);

        $loaded = $carts->activeCartFor(25);
        $loaded->changeQuantity((int) $mouseItem->id(), new Quantity(5));
        $loaded->removeItem((int) $laptopItem->id());
        $carts->save($loaded);

        $reloaded = $carts->activeCartFor(25);
        self::assertCount(1, $reloaded->items());
        self::assertSame($mouseItem->id(), $reloaded->items()[0]->id()); // same row, not re-inserted
        self::assertSame(5, $reloaded->items()[0]->quantity()->value);
    }

    public function testTransactionRollsBackEverything(): void
    {
        $stocks = new PdoStockRepository($this->pdo);

        try {
            (new TransactionManager($this->pdo))->run(function () use ($stocks): void {
                $stock = $stocks->get(102);
                $stock->reserve(new Quantity(1));
                $stocks->save($stock);
                throw new RuntimeException('something failed after the reservation');
            });
            self::fail('Exception was swallowed');
        } catch (RuntimeException) {
        }

        self::assertSame(1, $stocks->get(102)->available());
    }
}
