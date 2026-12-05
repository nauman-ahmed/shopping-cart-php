<?php

declare(strict_types=1);

namespace App\Exception;

final class BadRequestException extends ApiException
{
    public function statusCode(): int
    {
        return 400;
    }

    public static function invalidInput(string $message): self
    {
        return new self('INVALID_INPUT', $message);
    }

    public static function emptyCart(): self
    {
        return new self('EMPTY_CART', 'Your cart is empty');
    }
}
