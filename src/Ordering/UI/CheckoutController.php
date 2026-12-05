<?php

declare(strict_types=1);

namespace App\Ordering\UI;

use App\Http\MoneyFormatter;
use App\Ordering\Application\CheckoutService;
use App\Ordering\Application\Query\OrderQueries;
use App\Shared\Domain\CustomerId;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class CheckoutController
{
    public function __construct(
        private readonly CheckoutService $checkout,
        private readonly OrderQueries $orders,
    ) {
    }

    #[Route('/checkout', name: 'checkout', methods: ['POST'])]
    public function checkout(CustomerId $customer): JsonResponse
    {
        $orderId = $this->checkout->placeOrder($customer);
        $order = $this->orders->getForCustomer($customer, $orderId);

        return new JsonResponse([
            'orderId' => $order->id,
            'status' => $order->status,
            'total' => MoneyFormatter::euros($order->totals->total),
            'currency' => $order->totals->total->currency,
        ], JsonResponse::HTTP_CREATED);
    }
}
