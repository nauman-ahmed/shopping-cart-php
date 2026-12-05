<?php

declare(strict_types=1);

namespace App\Exception;

final class UnauthenticatedException extends ApiException
{
    public function statusCode(): int
    {
        return 401;
    }

    public static function missingUser(): self
    {
        return new self('UNAUTHENTICATED', 'Send an X-User-Id header with a valid user id');
    }
}
