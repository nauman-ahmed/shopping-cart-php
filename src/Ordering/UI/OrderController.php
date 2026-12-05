<?php

declare(strict_types=1);

namespace App\Ordering\UI;

use App\Http\JsonResponse;
use App\Http\MoneyFormatter;
use App\Http\Request;
use App\Ordering\Application\Query\OrderQueries;
use App\Ordering\Application\Query\OrderView;
use App\Ordering\Domain\OrderItem;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\OrderId;

final class OrderController
{
    public function __construct(private readonly OrderQueries $orders)
    {
    }

    public function list(Request $request): JsonResponse
    {
        $orders = array_map(
            static fn (OrderView $o): array => [
                'id' => $o->id,
                'total' => MoneyFormatter::euros($o->totals->total),
                'status' => $o->status,
                'created_at' => $o->createdAt->format('c'),
            ],
            $this->orders->listForCustomer(new CustomerId($request->userId())),
        );

        return new JsonResponse(200, ['data' => $orders]);
    }

    /** @param array{id: int} $params */
    public function show(Request $request, array $params): JsonResponse
    {
        $order = $this->orders->getForCustomer(new CustomerId($request->userId()), new OrderId($params['id']));

        return new JsonResponse(200, [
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
