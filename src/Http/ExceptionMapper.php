<?php

declare(strict_types=1);

namespace App\Http;

use App\Cart\CartItemNotFound;
use App\Cart\EmptyCart;
use App\Catalog\ProductNotFound;
use App\Inventory\InsufficientStock;
use App\Ordering\InvalidOrderStateTransition;
use App\Ordering\OrderBelongsToAnotherCustomer;
use App\Ordering\OrderNotFound;
use App\Shared\ConcurrencyConflict;
use App\Shared\DomainException;
use App\Shared\InvalidQuantity;

/**
 * The ONE place that translates business errors into HTTP.
 * The domain says "InsufficientStock"; only this class knows that means 409.
 */
final class ExceptionMapper
{
    /** @var array<class-string<DomainException>, array{int, string}> */
    private const array MAP = [
        InvalidQuantity::class => [400, 'INVALID_INPUT'],
        EmptyCart::class => [400, 'EMPTY_CART'],
        OrderBelongsToAnotherCustomer::class => [403, 'FORBIDDEN'],
        ProductNotFound::class => [404, 'PRODUCT_NOT_FOUND'],
        CartItemNotFound::class => [404, 'ITEM_NOT_FOUND'],
        OrderNotFound::class => [404, 'ORDER_NOT_FOUND'],
        InsufficientStock::class => [409, 'INSUFFICIENT_STOCK'],
        InvalidOrderStateTransition::class => [409, 'INVALID_ORDER_STATE'],
        ConcurrencyConflict::class => [409, 'CONCURRENT_MODIFICATION'],
    ];

    public function toResponse(DomainException $e): JsonResponse
    {
        // a business rule we forgot to map is still a client-side problem, not a crash
        [$status, $code] = self::MAP[$e::class] ?? [422, 'BUSINESS_RULE_VIOLATION'];

        return JsonResponse::error($status, $code, $e->getMessage(), $e->context());
    }
}
