<?php

declare(strict_types=1);

namespace App\Http;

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

    /** @param array<string, mixed> $details */
    public static function error(int $status, string $code, string $message, array $details = []): self
    {
        return new self($status, ['error' => $code, 'message' => $message, ...$details]);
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
