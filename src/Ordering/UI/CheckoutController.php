<?php

declare(strict_types=1);

namespace App\Ordering\UI;

use App\Http\JsonResponse;
use App\Http\MoneyFormatter;
use App\Http\Request;
use App\Ordering\Application\CheckoutService;
use App\Ordering\Application\Query\OrderQueries;
use App\Shared\Domain\CustomerId;

final class CheckoutController
{
    public function __construct(
        private readonly CheckoutService $checkout,
        private readonly OrderQueries $orders,
    ) {
    }

    public function checkout(Request $request): JsonResponse
    {
        $customer = new CustomerId($request->userId());
        $orderId = $this->checkout->placeOrder($customer);
        $order = $this->orders->getForCustomer($customer, $orderId);

        return new JsonResponse(201, [
            'orderId' => $order->id,
            'status' => $order->status,
            'total' => MoneyFormatter::euros($order->totals->total),
            'currency' => $order->totals->total->currency,
        ]);
    }
}
