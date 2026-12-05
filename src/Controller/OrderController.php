<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\JsonResponse;
use App\Http\MoneyFormatter;
use App\Http\Request;
use App\Service\OrderService;

final class OrderController
{
    public function __construct(private readonly OrderService $orders)
    {
    }

    public function list(Request $request): JsonResponse
    {
        $orders = array_map(
            static fn (array $o): array => array_merge($o, ['total' => MoneyFormatter::euros($o['total'])]),
            $this->orders->listForUser($request->userId()),
        );

        return new JsonResponse(200, ['data' => $orders]);
    }

    /** @param array{id: int} $params */
    public function show(Request $request, array $params): JsonResponse
    {
        ['order' => $order, 'items' => $items] = $this->orders->getForUser($request->userId(), $params['id']);

        return new JsonResponse(200, [
            'id' => $order['id'],
            'status' => $order['status'],
            // snake_case keys kept from stage 1 so existing clients don't break
            'items' => array_map(
                static fn (array $i): array => array_merge($i, ['unit_price' => MoneyFormatter::euros($i['unit_price'])]),
                $items,
            ),
            'subtotal' => MoneyFormatter::euros($order['subtotal']),
            'shipping' => MoneyFormatter::euros($order['shipping']),
            'total' => MoneyFormatter::euros($order['total']),
            'currency' => 'EUR',
            'createdAt' => $order['created_at'],
        ]);
    }
}
