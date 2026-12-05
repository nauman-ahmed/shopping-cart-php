<?php

declare(strict_types=1);

namespace Tests\E2E;

/**
 * Tests for the bugs fixed in stage 2. Several of these FAIL on the stage-1 code.
 */
final class SecurityTest extends ApiTestCase
{
    public function testCannotChangeSomeoneElsesCartItem(): void
    {
        [, $annasItem] = $this->addToCart(self::ANNA, self::MOUSE, 2);

        [$status] = $this->request('PATCH', "/cart/items/{$annasItem['id']}", self::BEN, ['quantity' => 40]);
        [, $annasCart] = $this->request('GET', '/cart', self::ANNA);

        self::assertSame(404, $status); // 404, not 403: don't even reveal that the item exists
        self::assertSame(2, $annasCart['items'][0]['quantity']);
    }

    public function testCannotDeleteSomeoneElsesCartItem(): void
    {
        [, $annasItem] = $this->addToCart(self::ANNA, self::MOUSE, 2);

        $this->request('DELETE', "/cart/items/{$annasItem['id']}", self::BEN);
        [, $annasCart] = $this->request('GET', '/cart', self::ANNA);

        self::assertCount(1, $annasCart['items']);
    }

    public function testSqlInjectionInUserHeaderIsRejected(): void
    {
        $curl = curl_init(TEST_BASE_URL . '/orders');
        curl_setopt_array($curl, [
            CURLOPT_HTTPHEADER => ['X-User-Id: 25 OR 1=1'],
            CURLOPT_RETURNTRANSFER => true,
        ]);
        curl_exec($curl);

        self::assertSame(401, curl_getinfo($curl, CURLINFO_RESPONSE_CODE));
    }

    public function testUnknownUserIsRejected(): void
    {
        [$status, $body] = $this->request('GET', '/cart', 999);

        self::assertSame(401, $status);
        self::assertSame('UNAUTHENTICATED', $body['error']);
    }

    public function testQuantityMustBeAnInteger(): void
    {
        [$status, $body] = $this->request('POST', '/cart/items', self::ANNA, ['productId' => self::MOUSE, 'quantity' => 'abc']);

        self::assertSame(400, $status);
        self::assertSame('INVALID_INPUT', $body['error']);
    }
}
