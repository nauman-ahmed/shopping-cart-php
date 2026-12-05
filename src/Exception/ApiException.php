<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

/**
 * Base class for every "expected" error the client should see as JSON.
 * The Kernel catches it and turns it into {"error": ..., "message": ..., ...details}.
 * Anything that is NOT an ApiException becomes a generic 500.
 */
abstract class ApiException extends RuntimeException
{
    /**
     * @param array<string, mixed> $details extra fields for the JSON body
     */
    public function __construct(
        private readonly string $errorCode,
        string $message,
        private readonly array $details = [],
    ) {
        parent::__construct($message);
    }

    abstract public function statusCode(): int;

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    /** @return array<string, mixed> */
    public function details(): array
    {
        return $this->details;
    }
}
