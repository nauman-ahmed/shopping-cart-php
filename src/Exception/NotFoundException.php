<?php

declare(strict_types=1);

namespace App\Exception;

final class NotFoundException extends ApiException
{
    public function statusCode(): int
    {
        return 404;
    }

    public static function route(string $method, string $path): self
    {
        return new self('NOT_FOUND', "No route for $method $path");
    }

    public static function product(int $productId): self
    {
        return new self('PRODUCT_NOT_FOUND', "Product $productId does not exist");
    }

    public static function cartItem(int $itemId): self
    {
        return new self('ITEM_NOT_FOUND', "Cart item $itemId not found");
    }

    public static function order(int $orderId): self
    {
        return new self('ORDER_NOT_FOUND', "Order $orderId not found");
    }
}
