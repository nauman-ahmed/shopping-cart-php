<?php

declare(strict_types=1);

namespace Tests\E2E;

use PHPUnit\Framework\TestCase;

/**
 * Base class for end-to-end tests: sends real HTTP requests to the running app.
 * Each test starts with a fresh database (demo data only).
 */
abstract class ApiTestCase extends TestCase
{
    protected const int ANNA = 25;
    protected const int BEN = 26;

    protected const int MOUSE = 101;   // €25, 50 in stock
    protected const int LAPTOP = 102;  // €999, 1 in stock
    protected const int CABLE = 103;   // €9, 0 in stock

    protected function setUp(): void
    {
        // the app creates the tables + demo data again on the next request
        @unlink(TEST_DB_PATH);
    }

    /**
     * @return array{0: int, 1: mixed} [status code, decoded JSON body]
     */
    protected function request(string $method, string $path, ?int $userId = null, ?array $body = null): array
    {
        $curl = curl_init(TEST_BASE_URL . $path);
        $headers = ['Content-Type: application/json'];
        if ($userId !== null) {
            $headers[] = "X-User-Id: $userId";
        }
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
        ]);
        if ($body !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($body));
        }

        $raw = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        return [$status, json_decode((string) $raw, true)];
    }

    protected function addToCart(int $userId, int $productId, int $quantity): array
    {
        return $this->request('POST', '/cart/items', $userId, ['productId' => $productId, 'quantity' => $quantity]);
    }
}
