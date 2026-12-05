<?php

declare(strict_types=1);

namespace App;

use App\Cart\CartController;
use App\Cart\CartService;
use App\Cart\PdoCartRepository;
use App\Catalog\PdoProductRepository;
use App\Catalog\ProductController;
use App\Catalog\ProductListQuery;
use App\Database\TransactionManager;
use App\Http\ExceptionMapper;
use App\Http\HttpException;
use App\Http\JsonResponse;
use App\Http\Request;
use App\Http\Router;
use App\Identity\UserRepository;
use App\Inventory\PdoStockRepository;
use App\Ordering\CheckoutController;
use App\Ordering\CheckoutService;
use App\Ordering\OrderController;
use App\Ordering\OrderService;
use App\Ordering\PdoOrderRepository;
use App\Payment\PaymentController;
use App\Payment\PaymentService;
use App\Payment\PdoPaymentRepository;
use App\Shared\DomainException;
use PDO;
use Throwable;

/**
 * Builds the object graph by hand (manual dependency injection) and handles one request.
 * This is the only place that knows which interface gets which implementation
 * (e.g. CartRepository -> PdoCartRepository).
 */
final class Kernel
{
    private readonly Router $router;
    private readonly UserRepository $users;
    private readonly ExceptionMapper $exceptions;

    public function __construct(PDO $pdo)
    {
        $transactions = new TransactionManager($pdo);
        $this->users = new UserRepository($pdo);
        $this->exceptions = new ExceptionMapper();

        $products = new PdoProductRepository($pdo);
        $carts = new PdoCartRepository($pdo);
        $stocks = new PdoStockRepository($pdo);
        $orders = new PdoOrderRepository($pdo);
        $payments = new PdoPaymentRepository($pdo);

        $product = new ProductController(new ProductListQuery($pdo));
        $cart = new CartController(new CartService($carts, $products, $transactions));
        $checkout = new CheckoutController(new CheckoutService($carts, $stocks, $orders, $transactions));
        $order = new OrderController(new OrderService($orders));
        $payment = new PaymentController(new PaymentService($orders, $stocks, $payments, $transactions));

        $this->router = new Router();
        $this->router->add('GET', '/products', $product->list(...), public: true);
        $this->router->add('GET', '/cart', $cart->show(...));
        $this->router->add('POST', '/cart/items', $cart->addItem(...));
        $this->router->add('PATCH', '/cart/items/{id}', $cart->changeQuantity(...));
        $this->router->add('DELETE', '/cart/items/{id}', $cart->removeItem(...));
        $this->router->add('DELETE', '/cart/items', $cart->clear(...));
        $this->router->add('POST', '/checkout', $checkout->checkout(...));
        $this->router->add('GET', '/orders', $order->list(...));
        $this->router->add('GET', '/orders/{id}', $order->show(...));
        $this->router->add('POST', '/orders/{id}/payments', $payment->pay(...));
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
