<?php

declare(strict_types=1);

namespace Tests\E2E;

final class OrderTest extends ApiTestCase
{
    private function placeOrder(int $userId): int
    {
        $this->addToCart($userId, self::MOUSE, 2);
        [, $body] = $this->request('POST', '/checkout', $userId);

        return $body['orderId'];
    }

    public function testListShowsOnlyMyOrders(): void
    {
        $annaOrder = $this->placeOrder(self::ANNA);
        $this->placeOrder(self::BEN);

        [$status, $body] = $this->request('GET', '/orders', self::ANNA);

        self::assertSame(200, $status);
        self::assertCount(1, $body['data']);
        self::assertSame($annaOrder, $body['data'][0]['id']);
        self::assertSame(55, $body['data'][0]['total']);
    }

    public function testOrderDetailsContainPriceSnapshot(): void
    {
        $orderId = $this->placeOrder(self::ANNA);

        [$status, $body] = $this->request('GET', "/orders/$orderId", self::ANNA);

        self::assertSame(200, $status);
        self::assertSame('PENDING_PAYMENT', $body['status']);
        self::assertSame(
            [['product_id' => self::MOUSE, 'product_name' => 'Wireless Mouse', 'unit_price' => 25, 'quantity' => 2]],
            $body['items'],
        );
        self::assertSame(50, $body['subtotal']);
        self::assertSame(5, $body['shipping']);
        self::assertSame(55, $body['total']);
    }

    public function testSomeoneElsesOrderReturns403(): void
    {
        $orderId = $this->placeOrder(self::ANNA);

        [$status, $body] = $this->request('GET', "/orders/$orderId", self::BEN);

        self::assertSame(403, $status);
        self::assertSame('FORBIDDEN', $body['error']);
    }

    public function testUnknownOrderReturns404(): void
    {
        [$status] = $this->request('GET', '/orders/999', self::ANNA);

        self::assertSame(404, $status);
    }
}
