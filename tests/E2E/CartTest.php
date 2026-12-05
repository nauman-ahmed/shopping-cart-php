<?php

declare(strict_types=1);

namespace Tests\E2E;

final class CartTest extends ApiTestCase
{
    public function testProductsAreVisibleWithoutLogin(): void
    {
        [$status, $body] = $this->request('GET', '/products');

        self::assertSame(200, $status);
        self::assertCount(3, $body);
        self::assertSame(['id' => 101, 'name' => 'Wireless Mouse', 'price' => 25, 'available' => 50], $body[0]);
    }

    public function testCartNeedsAUser(): void
    {
        [$status, $body] = $this->request('GET', '/cart');

        self::assertSame(401, $status);
        self::assertSame('UNAUTHENTICATED', $body['error']);
    }

    public function testNewCartIsEmpty(): void
    {
        [$status, $body] = $this->request('GET', '/cart', self::ANNA);

        self::assertSame(200, $status);
        self::assertSame([], $body['items']);
        self::assertSame(0, $body['total']);
    }

    public function testAddNewProductReturns201(): void
    {
        [$status, $body] = $this->addToCart(self::ANNA, self::MOUSE, 2);

        self::assertSame(201, $status);
        self::assertSame(self::MOUSE, $body['productId']);
        self::assertSame('Wireless Mouse', $body['productName']);
        self::assertSame(2, $body['quantity']);
        self::assertSame(25, $body['unitPrice']);
        self::assertSame(50, $body['subtotal']);
        self::assertSame('EUR', $body['currency']);
    }

    public function testAddingSameProductAgainIncreasesQuantityAndReturns200(): void
    {
        [, $first] = $this->addToCart(self::ANNA, self::MOUSE, 2);
        [$status, $second] = $this->addToCart(self::ANNA, self::MOUSE, 1);

        self::assertSame(200, $status);
        self::assertSame($first['id'], $second['id']);
        self::assertSame(3, $second['quantity']);
    }

    public function testCartTotalsMatchTheDesignExample(): void
    {
        $this->addToCart(self::ANNA, self::LAPTOP, 1);
        $this->addToCart(self::ANNA, self::MOUSE, 2);

        [$status, $body] = $this->request('GET', '/cart', self::ANNA);

        self::assertSame(200, $status);
        self::assertCount(2, $body['items']);
        self::assertSame(1049, $body['subtotal']);
        self::assertSame(5, $body['shipping']);
        self::assertSame(1054, $body['total']);
    }

    public function testZeroQuantityIsRejected(): void
    {
        [$status, $body] = $this->addToCart(self::ANNA, self::MOUSE, 0);

        self::assertSame(400, $status);
        self::assertSame('INVALID_INPUT', $body['error']);
    }

    public function testUnknownProductReturns404(): void
    {
        [$status, $body] = $this->addToCart(self::ANNA, 999, 1);

        self::assertSame(404, $status);
        self::assertSame('PRODUCT_NOT_FOUND', $body['error']);
    }

    public function testPatchSetsAbsoluteQuantity(): void
    {
        [, $item] = $this->addToCart(self::ANNA, self::MOUSE, 5);

        // sending the same PATCH twice still gives 3 (idempotent)
        $this->request('PATCH', "/cart/items/{$item['id']}", self::ANNA, ['quantity' => 3]);
        [$status, $body] = $this->request('PATCH', "/cart/items/{$item['id']}", self::ANNA, ['quantity' => 3]);

        self::assertSame(200, $status);
        self::assertSame(3, $body['quantity']);
        self::assertSame(75, $body['subtotal']);
    }

    public function testPatchUnknownItemReturns404(): void
    {
        [$status] = $this->request('PATCH', '/cart/items/999', self::ANNA, ['quantity' => 3]);

        self::assertSame(404, $status);
    }

    public function testDeleteOneItem(): void
    {
        [, $mouse] = $this->addToCart(self::ANNA, self::MOUSE, 1);
        $this->addToCart(self::ANNA, self::LAPTOP, 1);

        [$status] = $this->request('DELETE', "/cart/items/{$mouse['id']}", self::ANNA);
        [, $cart] = $this->request('GET', '/cart', self::ANNA);

        self::assertSame(204, $status);
        self::assertCount(1, $cart['items']);
        self::assertSame(self::LAPTOP, $cart['items'][0]['productId']);
    }

    public function testClearCart(): void
    {
        $this->addToCart(self::ANNA, self::MOUSE, 1);
        $this->addToCart(self::ANNA, self::LAPTOP, 1);

        [$status] = $this->request('DELETE', '/cart/items', self::ANNA);
        [, $cart] = $this->request('GET', '/cart', self::ANNA);

        self::assertSame(204, $status);
        self::assertSame([], $cart['items']);
    }

    public function testUnknownRouteReturns404(): void
    {
        [$status, $body] = $this->request('GET', '/nope', self::ANNA);

        self::assertSame(404, $status);
        self::assertSame('NOT_FOUND', $body['error']);
    }
}
