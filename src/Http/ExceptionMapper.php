<?php

declare(strict_types=1);

namespace App\Http;

use App\Cart\Domain\CartAlreadyCheckedOut;
use App\Cart\Domain\CartItemNotFound;
use App\Cart\Domain\EmptyCart;
use App\Cart\Domain\ProductNotInCatalog;
use App\Inventory\Domain\InsufficientStock;
use App\Ordering\Domain\CannotPlaceEmptyOrder;
use App\Ordering\Domain\InvalidOrderStateTransition;
use App\Ordering\Domain\OrderBelongsToAnotherCustomer;
use App\Ordering\Domain\OrderNotFound;
use App\Payment\Domain\PayableOrderNotFound;
use App\Shared\Domain\ConcurrencyConflict;
use App\Shared\Domain\DomainException;
use App\Shared\Domain\InvalidQuantity;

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
        CannotPlaceEmptyOrder::class => [400, 'EMPTY_CART'],
        OrderBelongsToAnotherCustomer::class => [403, 'FORBIDDEN'],
        ProductNotInCatalog::class => [404, 'PRODUCT_NOT_FOUND'],
        CartItemNotFound::class => [404, 'ITEM_NOT_FOUND'],
        OrderNotFound::class => [404, 'ORDER_NOT_FOUND'],
        PayableOrderNotFound::class => [404, 'ORDER_NOT_FOUND'],
        InsufficientStock::class => [409, 'INSUFFICIENT_STOCK'],
        InvalidOrderStateTransition::class => [409, 'INVALID_ORDER_STATE'],
        CartAlreadyCheckedOut::class => [409, 'CART_CHECKED_OUT'],
        ConcurrencyConflict::class => [409, 'CONCURRENT_MODIFICATION'],
    ];

    public function toResponse(DomainException $e): JsonResponse
    {
        // a business rule we forgot to map is still a client-side problem, not a crash
        [$status, $code] = self::MAP[$e::class] ?? [422, 'BUSINESS_RULE_VIOLATION'];

        return JsonResponse::error($status, $code, $e->getMessage(), $e->context());
    }
}
