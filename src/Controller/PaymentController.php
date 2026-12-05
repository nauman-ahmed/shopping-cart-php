<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\JsonResponse;
use App\Http\Request;
use App\Service\PaymentService;

final class PaymentController
{
    public function __construct(private readonly PaymentService $payments)
    {
    }

    /** @param array{id: int} $params */
    public function pay(Request $request, array $params): JsonResponse
    {
        $result = $this->payments->pay($request->userId(), $params['id'], $request->boolField('succeed', true));

        return new JsonResponse(201, [
            'orderId' => $result['orderId'],
            'paymentStatus' => $result['paymentStatus']->value,
            'orderStatus' => $result['orderStatus']->value,
        ]);
    }
}
