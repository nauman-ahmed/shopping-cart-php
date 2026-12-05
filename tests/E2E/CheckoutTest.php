<?php

declare(strict_types=1);

namespace Tests\E2E;

final class CheckoutTest extends ApiTestCase
{
    public function testCheckoutCreatesPendingOrder(): void
    {
        $this->addToCart(self::ANNA, self::LAPTOP, 1);
        $this->addToCart(self::ANNA, self::MOUSE, 2);

        [$status, $body] = $this->request('POST', '/checkout', self::ANNA);

        self::assertSame(201, $status);
        self::assertIsInt($body['orderId']);
        self::assertSame('PENDING_PAYMENT', $body['status']);
        self::assertSame(1054, $body['total']);
        self::assertSame('EUR', $body['currency']);
    }

    public function testCheckoutReservesStock(): void
    {
        $this->addToCart(self::ANNA, self::MOUSE, 2);
        $this->request('POST', '/checkout', self::ANNA);

        [, $products] = $this->request('GET', '/products');

        self::assertSame(48, $products[0]['available']);
    }

    public function testCheckoutEmptiesTheCart(): void
    {
        $this->addToCart(self::ANNA, self::MOUSE, 1);
        $this->request('POST', '/checkout', self::ANNA);

        [, $cart] = $this->request('GET', '/cart', self::ANNA);

        self::assertSame([], $cart['items']);
    }

    public function testEmptyCartCannotCheckout(): void
    {
        [$status, $body] = $this->request('POST', '/checkout', self::ANNA);

        self::assertSame(400, $status);
        self::assertSame('EMPTY_CART', $body['error']);
    }

    public function testOutOfStockReturns409WithDetails(): void
    {
        $this->addToCart(self::ANNA, self::CABLE, 2);

        [$status, $body] = $this->request('POST', '/checkout', self::ANNA);

        self::assertSame(409, $status);
        self::assertSame('INSUFFICIENT_STOCK', $body['error']);
        self::assertSame(self::CABLE, $body['productId']);
        self::assertSame(2, $body['requestedQuantity']);
        self::assertSame(0, $body['availableQuantity']);
    }

    public function testSecondBuyerOfLastLaptopGets409(): void
    {
        $this->addToCart(self::ANNA, self::LAPTOP, 1);
        $this->addToCart(self::BEN, self::LAPTOP, 1);

        [$annaStatus] = $this->request('POST', '/checkout', self::ANNA);
        [$benStatus] = $this->request('POST', '/checkout', self::BEN);

        self::assertSame(201, $annaStatus);
        self::assertSame(409, $benStatus);
    }

    public function testFailedCheckoutReservesNothing(): void
    {
        // mouse is in stock, cable is not -> the whole checkout must fail
        $this->addToCart(self::ANNA, self::MOUSE, 2);
        $this->addToCart(self::ANNA, self::CABLE, 1);

        $this->request('POST', '/checkout', self::ANNA);
        [, $products] = $this->request('GET', '/products');

        self::assertSame(50, $products[0]['available']);
    }
}
