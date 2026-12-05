<?php

declare(strict_types=1);

namespace App\Payment\UI;

use App\Http\JsonResponse;
use App\Http\Request;
use App\Payment\Application\PaymentService;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\OrderId;

final class PaymentController
{
    public function __construct(private readonly PaymentService $payments)
    {
    }

    /** @param array{id: int} $params */
    public function pay(Request $request, array $params): JsonResponse
    {
        $orderId = new OrderId($params['id']);
        ['payment' => $payment, 'orderStatus' => $orderStatus] = $this->payments->pay(
            new CustomerId($request->userId()),
            $orderId,
            $request->boolField('succeed', true),
        );

        return new JsonResponse(201, [
            'orderId' => $orderId->value,
            'paymentStatus' => $payment->status->value,
            'orderStatus' => $orderStatus,
        ]);
    }
}
