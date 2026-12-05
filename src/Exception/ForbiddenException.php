<?php

declare(strict_types=1);

namespace App\Exception;

final class ForbiddenException extends ApiException
{
    public function statusCode(): int
    {
        return 403;
    }

    public static function notYourOrder(): self
    {
        return new self('FORBIDDEN', 'This is not your order');
    }
}
