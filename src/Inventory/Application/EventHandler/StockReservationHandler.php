<?php

declare(strict_types=1);

namespace App\Inventory\Application\EventHandler;

use App\Inventory\Domain\StockRepository;
use App\Ordering\Domain\Event\OrderCancelled;
use App\Ordering\Domain\Event\OrderConfirmed;
use App\Ordering\Domain\Event\OrderPlaced;
use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;

/**
 * Inventory follows the order lifecycle by listening to Ordering's events:
 *
 *   OrderPlaced    -> reserve   (throws InsufficientStock -> the checkout rolls back)
 *   OrderConfirmed -> confirmSale
 *   OrderCancelled -> release   (compensating action of the saga)
 *
 * Ordering never calls Inventory directly; it only announces what happened.
 */
final class StockReservationHandler
{
    public function __construct(private readonly StockRepository $stocks)
    {
    }

    public function onOrderPlaced(OrderPlaced $event): void
    {
        $this->forEachLine($event->lines, static fn ($stock, Quantity $q) => $stock->reserve($q));
    }

    public function onOrderConfirmed(OrderConfirmed $event): void
    {
        $this->forEachLine($event->lines, static fn ($stock, Quantity $q) => $stock->confirmSale($q));
    }

    public function onOrderCancelled(OrderCancelled $event): void
    {
        $this->forEachLine($event->lines, static fn ($stock, Quantity $q) => $stock->release($q));
    }

    /**
     * @param list<array{productId: int, quantity: int}> $lines
     * @param callable(\App\Inventory\Domain\Stock, Quantity): void $change
     */
    private function forEachLine(array $lines, callable $change): void
    {
        foreach ($lines as $line) {
            $stock = $this->stocks->get(new ProductId($line['productId']));
            $change($stock, new Quantity($line['quantity']));
            $this->stocks->save($stock);
        }
    }
}
