<?php

declare(strict_types=1);

namespace App\Payment\UI;

use App\Payment\Application\PaymentService;
use App\Payment\UI\Request\PayRequest;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\OrderId;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class PaymentController
{
    public function __construct(private readonly PaymentService $payments)
    {
    }

    #[Route('/orders/{id}/payments', name: 'order_pay', requirements: ['id' => '[1-9]\d*'], methods: ['POST'])]
    public function pay(
        CustomerId $customer,
        int $id,
        #[MapRequestPayload(validationFailedStatusCode: 400)] ?PayRequest $body = null, // empty body = succeed
    ): JsonResponse {
        $orderId = new OrderId($id);
        ['payment' => $payment, 'orderStatus' => $orderStatus] = $this->payments->pay(
            $customer,
            $orderId,
            $body->succeed ?? true,
        );

        return new JsonResponse([
            'orderId' => $orderId->value,
            'paymentStatus' => $payment->status->value,
            'orderStatus' => $orderStatus,
        ], JsonResponse::HTTP_CREATED);
    }
}
