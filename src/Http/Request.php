<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Everything the app needs from one HTTP request, read once from PHP's globals.
 * Controllers use this instead of touching $_SERVER directly.
 */
final readonly class Request
{
    /**
     * @param array<string, mixed> $body decoded JSON body
     */
    public function __construct(
        public string $method,
        public string $path,
        public array $body = [],
        private ?int $userId = null,
    ) {
    }

    public static function fromGlobals(): self
    {
        $body = json_decode((string) file_get_contents('php://input'), true);

        return new self(
            method: $_SERVER['REQUEST_METHOD'] ?? 'GET',
            path: (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH),
            body: is_array($body) ? $body : [],
            userId: self::parseUserId($_SERVER['HTTP_X_USER_ID'] ?? null),
        );
    }

    public function hasUserId(): bool
    {
        return $this->userId !== null;
    }

    public function userId(): int
    {
        return $this->userId ?? throw HttpException::unauthenticated();
    }

    /** Reads a required integer from the JSON body. */
    public function intField(string $key): int
    {
        $value = $this->body[$key] ?? null;
        if (!is_int($value)) {
            throw HttpException::invalidInput("$key must be an integer");
        }

        return $value;
    }

    /** Reads a required id (positive integer) from the JSON body. */
    public function idField(string $key): int
    {
        $value = $this->intField($key);
        if ($value <= 0) {
            throw HttpException::invalidInput("$key must be a positive integer");
        }

        return $value;
    }

    public function boolField(string $key, bool $default): bool
    {
        $value = $this->body[$key] ?? $default;
        if (!is_bool($value)) {
            throw HttpException::invalidInput("$key must be true or false");
        }

        return $value;
    }

    /**
     * Only accept a positive whole number. Anything else ("25 OR 1=1", "abc", "-3")
     * is treated as "no user". This is what stops SQL injection through the header.
     */
    private static function parseUserId(mixed $header): ?int
    {
        $id = filter_var($header, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? null : $id;
    }
}
