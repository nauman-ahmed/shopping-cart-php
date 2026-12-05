<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\ForbiddenException;
use App\Exception\NotFoundException;
use App\Repository\OrderRepository;

final class OrderService
{
    public function __construct(private readonly OrderRepository $orders)
    {
    }

    /** @return list<array{id: int, total: int, status: string, created_at: string}> */
    public function listForUser(int $userId): array
    {
        return $this->orders->listForUser($userId);
    }

    /**
     * @return array{order: array<string, mixed>, items: list<array{product_id: int, product_name: string, unit_price: int, quantity: int}>}
     */
    public function getForUser(int $userId, int $orderId): array
    {
        $order = $this->orders->find($orderId) ?? throw NotFoundException::order($orderId);
        if ($order['user_id'] !== $userId) {
            throw ForbiddenException::notYourOrder();
        }

        return ['order' => $order, 'items' => $this->orders->items($orderId)];
    }
}
