<?php

declare(strict_types=1);

namespace App\Http;

use App\Exception\ApiException;

/**
 * A status code + data. Nothing is sent until send() is called,
 * so controllers stay easy to test (they just return an object).
 */
final readonly class JsonResponse
{
    public function __construct(
        public int $status,
        public mixed $data = null,
    ) {
    }

    public static function noContent(): self
    {
        return new self(204);
    }

    public static function fromException(ApiException $e): self
    {
        return new self($e->statusCode(), [
            'error' => $e->errorCode(),
            'message' => $e->getMessage(),
            ...$e->details(),
        ]);
    }

    public function send(): void
    {
        http_response_code($this->status);
        header('Content-Type: application/json');
        if ($this->status !== 204) {
            echo json_encode($this->data, JSON_THROW_ON_ERROR);
        }
    }
}
