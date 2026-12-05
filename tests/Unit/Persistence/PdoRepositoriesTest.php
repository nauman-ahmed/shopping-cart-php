<?php

declare(strict_types=1);

namespace Tests\Unit\Persistence;

use App\Cart\Domain\Cart;
use App\Cart\Infrastructure\PdoCartRepository;
use App\Inventory\Infrastructure\PdoStockRepository;
use App\Shared\Domain\ConcurrencyConflict;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;
use App\Shared\Infrastructure\Database;
use App\Shared\Infrastructure\IdSequence;
use App\Shared\Infrastructure\PdoTransactionManager;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Infrastructure tests against a real in-memory SQLite database,
 * because the thing we test here IS the SQL.
 */
final class PdoRepositoriesTest extends TestCase
{
    private const int LAPTOP = 102; // 1 in stock

    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = Database::connect(':memory:');
    }

    public function testOptimisticLockingStopsSecondBuyerOfLastLaptop(): void
    {
        $stocks = new PdoStockRepository($this->pdo);

        // two requests load the SAME stock row at the same time
        $customerA = $stocks->get(new ProductId(self::LAPTOP));
        $customerB = $stocks->get(new ProductId(self::LAPTOP));
        $customerA->reserve(new Quantity(1));
        $customerB->reserve(new Quantity(1)); // in memory both think 1 is available

        $stocks->save($customerA); // version 1 -> 2

        $this->expectException(ConcurrencyConflict::class);
        $stocks->save($customerB); // still loaded at version 1 -> refused
    }

    public function testIdsComeFromSequenceBeforeInsert(): void
    {
        $ids = new IdSequence($this->pdo);

        self::assertSame(1, $ids->next('orders'));
        self::assertSame(2, $ids->next('orders'));
        self::assertSame(1, $ids->next('payments')); // each table has its own sequence
    }

    public function testCartRoundTripKeepsItemIdsAndDeletesRemovedItems(): void
    {
        $carts = new PdoCartRepository($this->pdo, new IdSequence($this->pdo));
        $cart = Cart::open($carts->nextIdentity(), new CustomerId(25));
        $mouse = $cart->addProduct($carts->nextItemIdentity(), new ProductId(101), new Quantity(2));
        $laptop = $cart->addProduct($carts->nextItemIdentity(), new ProductId(102), new Quantity(1));
        $carts->save($cart);

        $loaded = $carts->activeCartFor(new CustomerId(25));
        $loaded->changeQuantity($mouse->id, new Quantity(5));
        $loaded->removeItem($laptop->id);
        $carts->save($loaded);

        $reloaded = $carts->activeCartFor(new CustomerId(25));
        self::assertCount(1, $reloaded->items());
        self::assertTrue($reloaded->items()[0]->id->equals($mouse->id)); // same row, not re-inserted
        self::assertSame(5, $reloaded->items()[0]->quantity()->value);
    }

    public function testClearingCartDeletesAllItemRows(): void
    {
        $carts = new PdoCartRepository($this->pdo, new IdSequence($this->pdo));
        $cart = Cart::open($carts->nextIdentity(), new CustomerId(25));
        $cart->addProduct($carts->nextItemIdentity(), new ProductId(101), new Quantity(2));
        $carts->save($cart);

        $cart->clear();
        $carts->save($cart);

        self::assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM cart_items')->fetchColumn());
    }

    public function testNestedTransactionJoinsOuterAndRollsBackEverything(): void
    {
        $transactions = new PdoTransactionManager($this->pdo);
        $stocks = new PdoStockRepository($this->pdo);

        try {
            $transactions->run(function () use ($transactions, $stocks): void {
                $transactions->run(function () use ($stocks): void { // inner use case joins the outer one
                    $stock = $stocks->get(new ProductId(self::LAPTOP));
                    $stock->reserve(new Quantity(1));
                    $stocks->save($stock);
                });
                throw new RuntimeException('outer use case fails after the inner one finished');
            });
            self::fail('Exception was swallowed');
        } catch (RuntimeException) {
        }

        self::assertSame(1, $stocks->get(new ProductId(self::LAPTOP))->available()); // inner work rolled back too
    }
}
