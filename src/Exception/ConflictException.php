<?php

declare(strict_types=1);

namespace App\Exception;

use App\Enum\OrderStatus;

/**
 * 409: the request is valid, but it conflicts with the current state of the data.
 */
final class ConflictException extends ApiException
{
    public function statusCode(): int
    {
        return 409;
    }

    public static function insufficientStock(int $productId, int $requested, int $available): self
    {
        return new self('INSUFFICIENT_STOCK', "Only $available units are available.", [
            'productId' => $productId,
            'requestedQuantity' => $requested,
            'availableQuantity' => $available,
        ]);
    }

    public static function invalidOrderState(OrderStatus $current): self
    {
        return new self('INVALID_ORDER_STATE', "Order is {$current->value}");
    }
}
