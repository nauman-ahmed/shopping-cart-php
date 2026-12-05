<?php

declare(strict_types=1);

namespace App\Cart;

use App\Http\JsonResponse;
use App\Http\MoneyFormatter;
use App\Http\Request;

final class CartController
{
    public function __construct(private readonly CartService $cart)
    {
    }

    public function show(Request $request): JsonResponse
    {
        $cart = $this->cart->getCart($request->userId());
        $totals = $cart->totals();

        return new JsonResponse(200, [
            'cartId' => $cart->id(),
            'items' => array_map(self::item(...), $cart->items()),
            'subtotal' => MoneyFormatter::euros($totals->subtotal),
            'shipping' => MoneyFormatter::euros($totals->shipping),
            'total' => MoneyFormatter::euros($totals->total),
            'currency' => 'EUR',
        ]);
    }

    public function addItem(Request $request): JsonResponse
    {
        $result = $this->cart->addItem($request->userId(), $request->intField('productId'), $request->intField('quantity'));

        return new JsonResponse($result['created'] ? 201 : 200, self::item($result['item']) + ['currency' => 'EUR']);
    }

    /** @param array{id: int} $params */
    public function changeQuantity(Request $request, array $params): JsonResponse
    {
        $item = $this->cart->changeQuantity($request->userId(), $params['id'], $request->intField('quantity'));

        return new JsonResponse(200, self::item($item) + ['currency' => 'EUR']);
    }

    /** @param array{id: int} $params */
    public function removeItem(Request $request, array $params): JsonResponse
    {
        $this->cart->removeItem($request->userId(), $params['id']);

        return JsonResponse::noContent();
    }

    public function clear(Request $request): JsonResponse
    {
        $this->cart->clear($request->userId());

        return JsonResponse::noContent();
    }

    /** @return array<string, mixed> */
    private static function item(CartItem $item): array
    {
        return [
            'id' => $item->id(),
            'productId' => $item->productId,
            'productName' => $item->productName,
            'quantity' => $item->quantity()->value,
            'unitPrice' => MoneyFormatter::euros($item->unitPrice),
            'subtotal' => MoneyFormatter::euros($item->lineTotal()),
        ];
    }
}
