<?php

declare(strict_types=1);

namespace App\Http;

use RuntimeException;

/**
 * Errors that only exist because of HTTP: bad JSON, missing login header, unknown URL.
 * Business errors are NOT here; they are DomainExceptions inside the modules.
 */
final class HttpException extends RuntimeException
{
    private function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function invalidInput(string $message): self
    {
        return new self(400, 'INVALID_INPUT', $message);
    }

    public static function unauthenticated(): self
    {
        return new self(401, 'UNAUTHENTICATED', 'Send an X-User-Id header with a valid user id');
    }

    public static function routeNotFound(string $method, string $path): self
    {
        return new self(404, 'NOT_FOUND', "No route for $method $path");
    }
}
