<?php

declare(strict_types=1);

namespace Tests\E2E;

final class PaymentTest extends ApiTestCase
{
    private function placeOrder(int $userId, int $productId, int $quantity): int
    {
        $this->addToCart($userId, $productId, $quantity);
        [, $body] = $this->request('POST', '/checkout', $userId);

        return $body['orderId'];
    }

    private function availableStock(int $productId): int
    {
        [, $products] = $this->request('GET', '/products');
        foreach ($products as $product) {
            if ($product['id'] === $productId) {
                return $product['available'];
            }
        }
        self::fail("Product $productId not found");
    }

    public function testSuccessfulPaymentConfirmsOrder(): void
    {
        $orderId = $this->placeOrder(self::ANNA, self::MOUSE, 2);

        [$status, $body] = $this->request('POST', "/orders/$orderId/payments", self::ANNA, ['succeed' => true]);
        [, $order] = $this->request('GET', "/orders/$orderId", self::ANNA);

        self::assertSame(201, $status);
        self::assertSame(['orderId' => $orderId, 'paymentStatus' => 'SUCCEEDED', 'orderStatus' => 'CONFIRMED'], $body);
        self::assertSame('CONFIRMED', $order['status']);
        self::assertSame(48, $this->availableStock(self::MOUSE)); // sold, not given back
    }

    public function testFailedPaymentCancelsOrderAndReleasesStock(): void
    {
        $orderId = $this->placeOrder(self::ANNA, self::MOUSE, 2);

        [$status, $body] = $this->request('POST', "/orders/$orderId/payments", self::ANNA, ['succeed' => false]);

        self::assertSame(201, $status);
        self::assertSame('CANCELLED', $body['orderStatus']);
        self::assertSame(50, $this->availableStock(self::MOUSE)); // compensating action
    }

    public function testCannotPayTwice(): void
    {
        $orderId = $this->placeOrder(self::ANNA, self::MOUSE, 1);
        $this->request('POST', "/orders/$orderId/payments", self::ANNA, ['succeed' => true]);

        [$status, $body] = $this->request('POST', "/orders/$orderId/payments", self::ANNA, ['succeed' => true]);

        self::assertSame(409, $status);
        self::assertSame('INVALID_ORDER_STATE', $body['error']);
    }

    public function testCannotPaySomeoneElsesOrder(): void
    {
        $orderId = $this->placeOrder(self::ANNA, self::MOUSE, 1);

        [$status] = $this->request('POST', "/orders/$orderId/payments", self::BEN, ['succeed' => true]);

        self::assertSame(404, $status);
    }
}
