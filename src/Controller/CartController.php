<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\JsonResponse;
use App\Http\MoneyFormatter;
use App\Http\Request;
use App\Service\CartService;

/**
 * Thin controller: read input -> call the service -> shape the JSON.
 * No SQL and no business rules here.
 */
final class CartController
{
    public function __construct(private readonly CartService $cart)
    {
    }

    public function show(Request $request): JsonResponse
    {
        $cart = $this->cart->getCart($request->userId());

        return new JsonResponse(200, [
            'cartId' => $cart['cartId'],
            'items' => array_map(self::item(...), $cart['items']),
            'subtotal' => MoneyFormatter::euros($cart['totals']['subtotal']),
            'shipping' => MoneyFormatter::euros($cart['totals']['shipping']),
            'total' => MoneyFormatter::euros($cart['totals']['total']),
            'currency' => 'EUR',
        ]);
    }

    public function addItem(Request $request): JsonResponse
    {
        $result = $this->cart->addItem(
            $request->userId(),
            $request->intField('productId'),
            $request->intField('quantity'),
        );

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

    /**
     * @param array{id: int, product_id: int, name: string, price: int, quantity: int} $item
     * @return array<string, mixed>
     */
    private static function item(array $item): array
    {
        return [
            'id' => $item['id'],
            'productId' => $item['product_id'],
            'productName' => $item['name'],
            'quantity' => $item['quantity'],
            'unitPrice' => MoneyFormatter::euros($item['price']),
            'subtotal' => MoneyFormatter::euros($item['price'] * $item['quantity']),
        ];
    }
}
