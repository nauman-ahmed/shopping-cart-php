<?php

declare(strict_types=1);

namespace Tests\Unit\Ordering;

use App\Ordering\Application\CheckoutService;
use App\Ordering\Application\Port\CheckoutLine;
use App\Ordering\Application\Port\CheckoutSource;
use App\Ordering\Domain\CannotPlaceEmptyOrder;
use App\Ordering\Domain\Event\OrderPlaced;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderRepository;
use App\Shared\Application\EventBus;
use App\Shared\Application\TransactionManager;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\DomainEvent;
use App\Shared\Domain\Money;
use App\Shared\Domain\OrderId;
use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;
use PHPUnit\Framework\TestCase;

/**
 * Application-layer test with in-memory fakes for every port.
 * No database, no Cart module, no Inventory module: this is what the
 * interfaces (ports) buy us.
 */
final class CheckoutServiceTest extends TestCase
{
    /** @var list<DomainEvent> */
    private array $published = [];
    /** @var array<int, Order> */
    private array $savedOrders = [];

    private function service(array $lines): CheckoutService
    {
        $source = new class ($lines) implements CheckoutSource {
            public function __construct(private array $lines)
            {
            }

            public function linesFor(CustomerId $customerId): array
            {
                return $this->lines;
            }
        };

        $orders = new class ($this->savedOrders) implements OrderRepository {
            private int $lastId = 1000;

            public function __construct(private array &$saved)
            {
            }

            public function nextIdentity(): OrderId
            {
                return new OrderId(++$this->lastId);
            }

            public function find(OrderId $id): ?Order
            {
                return $this->saved[$id->value] ?? null;
            }

            public function listForCustomer(CustomerId $customerId): array
            {
                return [];
            }

            public function save(Order $order): void
            {
                $this->saved[$order->id->value] = $order;
            }
        };

        $events = new class ($this->published) implements EventBus {
            public function __construct(private array &$published)
            {
            }

            public function publish(DomainEvent ...$events): void
            {
                array_push($this->published, ...$events);
            }
        };

        $transactions = new class implements TransactionManager {
            public function run(callable $work): mixed
            {
                return $work();
            }
        };

        return new CheckoutService($source, $orders, $events, $transactions);
    }

    public function testPlacesOrderAndPublishesOrderPlaced(): void
    {
        $service = $this->service([
            new CheckoutLine(new ProductId(101), 'Wireless Mouse', Money::eur(2500), new Quantity(2)),
        ]);

        $orderId = $service->placeOrder(new CustomerId(25));

        self::assertSame(1001, $orderId->value);
        self::assertSame(5500, $this->savedOrders[1001]->totals->total->cents);
        self::assertCount(1, $this->published);
        self::assertInstanceOf(OrderPlaced::class, $this->published[0]);
        self::assertSame(25, $this->published[0]->customerId);
    }

    public function testEmptyCheckoutPublishesNothing(): void
    {
        try {
            $this->service([])->placeOrder(new CustomerId(25));
            self::fail('Expected CannotPlaceEmptyOrder');
        } catch (CannotPlaceEmptyOrder) {
        }

        self::assertSame([], $this->published);
        self::assertSame([], $this->savedOrders);
    }
}
