<?php

declare(strict_types=1);

namespace App\Ordering\UI;

use App\Http\MoneyFormatter;
use App\Ordering\Application\Query\OrderQueries;
use App\Ordering\Application\Query\OrderView;
use App\Ordering\Domain\OrderItem;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\OrderId;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
#[Route('/orders')]
final class OrderController
{
    public function __construct(private readonly OrderQueries $orders)
    {
    }

    #[Route('', name: 'orders_list', methods: ['GET'])]
    public function list(CustomerId $customer): JsonResponse
    {
        $orders = array_map(
            static fn (OrderView $o): array => [
                'id' => $o->id,
                'total' => MoneyFormatter::euros($o->totals->total),
                'status' => $o->status,
                'created_at' => $o->createdAt->format('c'),
            ],
            $this->orders->listForCustomer($customer),
        );

        return new JsonResponse(['data' => $orders]);
    }

    #[Route('/{id}', name: 'orders_show', requirements: ['id' => '[1-9]\d*'], methods: ['GET'])]
    public function show(CustomerId $customer, int $id): JsonResponse
    {
        $order = $this->orders->getForCustomer($customer, new OrderId($id));

        return new JsonResponse([
            'id' => $order->id,
            'status' => $order->status,
            // snake_case keys kept from stage 1 so existing clients don't break
            'items' => array_map(
                static fn (OrderItem $i): array => [
                    'product_id' => $i->productId->value,
                    'product_name' => $i->productName,
                    'unit_price' => MoneyFormatter::euros($i->unitPrice),
                    'quantity' => $i->quantity->value,
                ],
                $order->items,
            ),
            'subtotal' => MoneyFormatter::euros($order->totals->subtotal),
            'shipping' => MoneyFormatter::euros($order->totals->shipping),
            'total' => MoneyFormatter::euros($order->totals->total),
            'currency' => $order->totals->total->currency,
            'createdAt' => $order->createdAt->format('c'),
        ]);
    }
}
