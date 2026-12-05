<?php

declare(strict_types=1);

namespace App\Cart\UI;

use App\Cart\Application\CartService;
use App\Cart\Application\Query\CartItemView;
use App\Cart\Application\Query\CartQuery;
use App\Cart\Domain\CartItemId;
use App\Cart\UI\Request\AddCartItemRequest;
use App\Cart\UI\Request\ChangeQuantityRequest;
use App\Http\MoneyFormatter;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;
use RuntimeException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * UI layer: HTTP -> command/query -> JSON. Symfony gives us:
 *   CustomerId $customer      from CurrentCustomerResolver (X-User-Id header, else 401)
 *   int $id                   from the URL, only positive numbers match the route
 *   #[MapRequestPayload] DTO  JSON body -> typed object (wrong types -> 400)
 */
#[AsController]
#[Route('/cart')]
final class CartController
{
    private const string ID = '[1-9]\d*';

    public function __construct(
        private readonly CartService $commands,
        private readonly CartQuery $queries,
    ) {
    }

    #[Route('', name: 'cart_show', methods: ['GET'])]
    public function show(CustomerId $customer): JsonResponse
    {
        $this->commands->openCart($customer);
        $cart = $this->queries->activeCartOf($customer) ?? throw new RuntimeException('Cart was just opened');
        $totals = $cart->totals();

        return new JsonResponse([
            'cartId' => $cart->cartId,
            'items' => array_map(self::item(...), $cart->items),
            'subtotal' => MoneyFormatter::euros($totals->subtotal),
            'shipping' => MoneyFormatter::euros($totals->shipping),
            'total' => MoneyFormatter::euros($totals->total),
            'currency' => 'EUR',
        ]);
    }

    #[Route('/items', name: 'cart_add_item', methods: ['POST'])]
    public function addItem(
        CustomerId $customer,
        #[MapRequestPayload(validationFailedStatusCode: 400)] AddCartItemRequest $body,
    ): JsonResponse {
        $result = $this->commands->addItem($customer, new ProductId($body->productId), new Quantity($body->quantity));

        return new JsonResponse($this->itemResponse($customer, $result['itemId']->value), $result['created'] ? 201 : 200);
    }

    #[Route('/items/{id}', name: 'cart_change_quantity', requirements: ['id' => self::ID], methods: ['PATCH'])]
    public function changeQuantity(
        CustomerId $customer,
        int $id,
        #[MapRequestPayload(validationFailedStatusCode: 400)] ChangeQuantityRequest $body,
    ): JsonResponse {
        $this->commands->changeQuantity($customer, new CartItemId($id), new Quantity($body->quantity));

        return new JsonResponse($this->itemResponse($customer, $id));
    }

    #[Route('/items/{id}', name: 'cart_remove_item', requirements: ['id' => self::ID], methods: ['DELETE'])]
    public function removeItem(CustomerId $customer, int $id): Response
    {
        $this->commands->removeItem($customer, new CartItemId($id));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    #[Route('/items', name: 'cart_clear', methods: ['DELETE'])]
    public function clear(CustomerId $customer): Response
    {
        $this->commands->clear($customer);

        return new Response(status: Response::HTTP_NO_CONTENT);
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
