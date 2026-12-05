<?php

declare(strict_types=1);

namespace App;

use App\Controller\CartController;
use App\Controller\CheckoutController;
use App\Controller\OrderController;
use App\Controller\PaymentController;
use App\Controller\ProductController;
use App\Database\TransactionManager;
use App\Exception\ApiException;
use App\Exception\UnauthenticatedException;
use App\Http\JsonResponse;
use App\Http\Request;
use App\Http\Router;
use App\Repository\CartRepository;
use App\Repository\InventoryRepository;
use App\Repository\OrderRepository;
use App\Repository\PaymentRepository;
use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use App\Service\CartService;
use App\Service\CheckoutService;
use App\Service\OrderService;
use App\Service\PaymentService;
use App\Service\PriceCalculator;
use PDO;
use Throwable;

/**
 * Builds the whole object graph by hand (manual dependency injection: every
 * class gets what it needs through its constructor) and handles one request.
 * In stage 5 Symfony's container will do the wiring for us.
 */
final class Kernel
{
    private readonly Router $router;
    private readonly UserRepository $users;

    public function __construct(PDO $pdo)
    {
        $transactions = new TransactionManager($pdo);
        $prices = new PriceCalculator();

        $this->users = new UserRepository($pdo);
        $products = new ProductRepository($pdo);
        $carts = new CartRepository($pdo);
        $inventory = new InventoryRepository($pdo);
        $orders = new OrderRepository($pdo);
        $payments = new PaymentRepository($pdo);

        $product = new ProductController($products);
        $cart = new CartController(new CartService($carts, $products, $prices));
        $checkout = new CheckoutController(new CheckoutService($carts, $inventory, $orders, $prices, $transactions));
        $order = new OrderController(new OrderService($orders));
        $payment = new PaymentController(new PaymentService($orders, $payments, $inventory, $transactions));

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
        } catch (ApiException $e) {
            // expected errors: the client gets a clear code + message
            return JsonResponse::fromException($e);
        } catch (Throwable $e) {
            // unexpected errors: log the details for us, show nothing internal to the client
            error_log((string) $e);

            return new JsonResponse(500, ['error' => 'SERVER_ERROR', 'message' => 'Something went wrong']);
        }
    }

    private function authenticate(Request $request): void
    {
        if (!$request->hasUserId() || !$this->users->exists($request->userId())) {
            throw UnauthenticatedException::missingUser();
        }
    }
}
