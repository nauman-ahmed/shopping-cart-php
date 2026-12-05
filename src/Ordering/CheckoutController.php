<?php

declare(strict_types=1);

namespace App\Ordering;

use App\Http\JsonResponse;
use App\Http\MoneyFormatter;
use App\Http\Request;

final class CheckoutController
{
    public function __construct(private readonly CheckoutService $checkout)
    {
    }

    public function checkout(Request $request): JsonResponse
    {
        $order = $this->checkout->checkout($request->userId());

        return new JsonResponse(201, [
            'orderId' => $order->id(),
            'status' => $order->status()->value,
            'total' => MoneyFormatter::euros($order->totals->total),
            'currency' => $order->totals->total->currency,
        ]);
    }
}
