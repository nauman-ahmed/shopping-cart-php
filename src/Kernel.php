<?php

declare(strict_types=1);

namespace App;

use App\Cart\Application\CartService;
use App\Cart\Application\EventHandler\CheckOutCartWhenOrderPlaced;
use App\Cart\Infrastructure\CatalogProductAdapter;
use App\Cart\Infrastructure\PdoCartRepository;
use App\Cart\Infrastructure\SqlCartQuery;
use App\Cart\UI\CartController;
use App\Catalog\Infrastructure\PdoProductRepository;
use App\Catalog\Infrastructure\SqlProductCatalogQuery;
use App\Catalog\UI\ProductController;
use App\Http\ExceptionMapper;
use App\Http\HttpException;
use App\Http\JsonResponse;
use App\Http\Request;
use App\Http\Router;
use App\Identity\Infrastructure\PdoUserRepository;
use App\Inventory\Application\EventHandler\StockReservationHandler;
use App\Inventory\Infrastructure\PdoStockRepository;
use App\Ordering\Application\CheckoutService;
use App\Ordering\Application\OrderPaymentService;
use App\Ordering\Application\Query\OrderQueries;
use App\Ordering\Domain\Event\OrderCancelled;
use App\Ordering\Domain\Event\OrderConfirmed;
use App\Ordering\Domain\Event\OrderPlaced;
use App\Ordering\Infrastructure\CartCheckoutSource;
use App\Ordering\Infrastructure\PdoOrderRepository;
use App\Ordering\UI\CheckoutController;
use App\Ordering\UI\OrderController;
use App\Payment\Application\PaymentService;
use App\Payment\Infrastructure\OrderingAdapter;
use App\Payment\Infrastructure\PdoPaymentRepository;
use App\Payment\UI\PaymentController;
use App\Shared\Domain\DomainException;
use App\Shared\Infrastructure\IdSequence;
use App\Shared\Infrastructure\PdoTransactionManager;
use App\Shared\Infrastructure\SynchronousEventBus;
use PDO;
use Throwable;

/**
 * Composition root: the ONLY place that knows every concrete class.
 * It plugs adapters into ports, subscribes event handlers, and registers routes.
 * In stage 5 Symfony's container and config replace this file.
 */
final class Kernel
{
    private readonly Router $router;
    private readonly PdoUserRepository $users;
    private readonly ExceptionMapper $exceptions;

    public function __construct(PDO $pdo)
    {
        $transactions = new PdoTransactionManager($pdo);
        $events = new SynchronousEventBus($pdo);
        $ids = new IdSequence($pdo);
        $this->users = new PdoUserRepository($pdo);
        $this->exceptions = new ExceptionMapper();

        // --- Catalog
        $products = new PdoProductRepository($pdo);
        $productController = new ProductController(new SqlProductCatalogQuery($pdo));

        // --- Cart
        $carts = new PdoCartRepository($pdo, $ids);
        $cartQuery = new SqlCartQuery($pdo);
        $cartController = new CartController(
            new CartService($carts, new CatalogProductAdapter($products), $transactions),
            $cartQuery,
        );

        // --- Inventory
        $stockHandler = new StockReservationHandler(new PdoStockRepository($pdo));

        // --- Ordering
        $orders = new PdoOrderRepository($pdo, $ids);
        $orderQueries = new OrderQueries($orders);
        $orderPayments = new OrderPaymentService($orders, $events, $transactions);
        $checkoutController = new CheckoutController(
            new CheckoutService(new CartCheckoutSource($cartQuery), $orders, $events, $transactions),
            $orderQueries,
        );
        $orderController = new OrderController($orderQueries);

        // --- Payment
        $paymentController = new PaymentController(new PaymentService(
            new OrderingAdapter($orderQueries, $orderPayments),
            new PdoPaymentRepository($pdo, $ids),
            $transactions,
        ));

        // --- Who reacts to which event (handlers run in subscription order)
        $events->subscribe(OrderPlaced::class, $stockHandler->onOrderPlaced(...));
        $events->subscribe(OrderPlaced::class, new CheckOutCartWhenOrderPlaced($carts));
        $events->subscribe(OrderConfirmed::class, $stockHandler->onOrderConfirmed(...));
        $events->subscribe(OrderCancelled::class, $stockHandler->onOrderCancelled(...));

        // --- Routes
        $this->router = new Router();
        $this->router->add('GET', '/products', $productController->list(...), public: true);
        $this->router->add('GET', '/cart', $cartController->show(...));
        $this->router->add('POST', '/cart/items', $cartController->addItem(...));
        $this->router->add('PATCH', '/cart/items/{id}', $cartController->changeQuantity(...));
        $this->router->add('DELETE', '/cart/items/{id}', $cartController->removeItem(...));
        $this->router->add('DELETE', '/cart/items', $cartController->clear(...));
        $this->router->add('POST', '/checkout', $checkoutController->checkout(...));
        $this->router->add('GET', '/orders', $orderController->list(...));
        $this->router->add('GET', '/orders/{id}', $orderController->show(...));
        $this->router->add('POST', '/orders/{id}/payments', $paymentController->pay(...));
    }

    public function handle(Request $request): JsonResponse
    {
        try {
            $route = $this->router->match($request->method, $request->path);
            if (!$route['public']) {
                $this->authenticate($request);
            }

            return ($route['handler'])($request, $route['params']);
        } catch (HttpException $e) {
            return JsonResponse::error($e->status, $e->errorCode, $e->getMessage());
        } catch (DomainException $e) {
            return $this->exceptions->toResponse($e);
        } catch (Throwable $e) {
            error_log((string) $e);

            return JsonResponse::error(500, 'SERVER_ERROR', 'Something went wrong');
        }
    }

    private function authenticate(Request $request): void
    {
        if (!$request->hasUserId() || !$this->users->exists($request->userId())) {
            throw HttpException::unauthenticated();
        }
    }
}
