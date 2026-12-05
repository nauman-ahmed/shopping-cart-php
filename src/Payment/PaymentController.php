<?php

declare(strict_types=1);

namespace App\Payment;

use App\Http\JsonResponse;
use App\Http\Request;

final class PaymentController
{
    public function __construct(private readonly PaymentService $payments)
    {
    }

    /** @param array{id: int} $params */
    public function pay(Request $request, array $params): JsonResponse
    {
        ['order' => $order, 'payment' => $payment] = $this->payments->pay(
            $request->userId(),
            $params['id'],
            $request->boolField('succeed', true),
        );

        return new JsonResponse(201, [
            'orderId' => $order->id(),
            'paymentStatus' => $payment->status->value,
            'orderStatus' => $order->status()->value,
        ]);
    }
}
