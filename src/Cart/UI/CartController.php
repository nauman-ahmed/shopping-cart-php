<?php

declare(strict_types=1);

namespace App\Cart\UI;

use App\Cart\Application\CartService;
use App\Cart\Application\Query\CartItemView;
use App\Cart\Application\Query\CartQuery;
use App\Cart\Domain\CartItemId;
use App\Http\JsonResponse;
use App\Http\MoneyFormatter;
use App\Http\Request;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;
use RuntimeException;

/**
 * UI layer: turns HTTP into commands/queries and results into JSON.
 * Pattern for writes: run the command, then read the result back through the query side.
 */
final class CartController
{
    public function __construct(
        private readonly CartService $commands,
        private readonly CartQuery $queries,
    ) {
    }

    public function show(Request $request): JsonResponse
    {
        $customer = new CustomerId($request->userId());
        $this->commands->openCart($customer);
        $cart = $this->queries->activeCartOf($customer) ?? throw new RuntimeException('Cart was just opened');
        $totals = $cart->totals();

        return new JsonResponse(200, [
            'cartId' => $cart->cartId,
            'items' => array_map(self::item(...), $cart->items),
            'subtotal' => MoneyFormatter::euros($totals->subtotal),
            'shipping' => MoneyFormatter::euros($totals->shipping),
            'total' => MoneyFormatter::euros($totals->total),
            'currency' => 'EUR',
        ]);
    }

    public function addItem(Request $request): JsonResponse
    {
        $customer = new CustomerId($request->userId());
        $quantity = new Quantity($request->intField('quantity'));
        $result = $this->commands->addItem($customer, new ProductId($request->idField('productId')), $quantity);

        return new JsonResponse($result['created'] ? 201 : 200, $this->itemResponse($customer, $result['itemId']->value));
    }

    /** @param array{id: int} $params */
    public function changeQuantity(Request $request, array $params): JsonResponse
    {
        $customer = new CustomerId($request->userId());
        $quantity = new Quantity($request->intField('quantity'));
        $this->commands->changeQuantity($customer, new CartItemId($params['id']), $quantity);

        return new JsonResponse(200, $this->itemResponse($customer, $params['id']));
    }

    /** @param array{id: int} $params */
    public function removeItem(Request $request, array $params): JsonResponse
    {
        $this->commands->removeItem(new CustomerId($request->userId()), new CartItemId($params['id']));

        return JsonResponse::noContent();
    }

    public function clear(Request $request): JsonResponse
    {
        $this->commands->clear(new CustomerId($request->userId()));

        return JsonResponse::noContent();
    }

    /** @return array<string, mixed> */
    private function itemResponse(CustomerId $customer, int $itemId): array
    {
        $item = $this->queries->itemOf($customer, $itemId) ?? throw new RuntimeException("Item $itemId was just saved");

        return self::item($item) + ['currency' => 'EUR'];
    }

    /** @return array<string, mixed> */
    private static function item(CartItemView $item): array
    {
        return [
            'id' => $item->id,
            'productId' => $item->productId,
            'productName' => $item->productName,
            'quantity' => $item->quantity,
            'unitPrice' => MoneyFormatter::euros($item->unitPrice),
            'subtotal' => MoneyFormatter::euros($item->lineTotal()),
        ];
    }
}
