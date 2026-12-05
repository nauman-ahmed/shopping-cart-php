<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\JsonResponse;
use App\Http\MoneyFormatter;
use App\Http\Request;
use App\Service\CheckoutService;

final class CheckoutController
{
    public function __construct(private readonly CheckoutService $checkout)
    {
    }

    public function checkout(Request $request): JsonResponse
    {
        $order = $this->checkout->checkout($request->userId());

        return new JsonResponse(201, [
            'orderId' => $order['orderId'],
            'status' => $order['status']->value,
            'total' => MoneyFormatter::euros($order['total']),
            'currency' => 'EUR',
        ]);
    }
}
