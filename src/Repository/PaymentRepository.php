<?php

declare(strict_types=1);

namespace App\Repository;

use App\Enum\PaymentStatus;
use PDO;

final class PaymentRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(int $orderId, int $amount, PaymentStatus $status): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO payments (order_id, amount, status, created_at) VALUES (?, ?, ?, ?)');
        $stmt->execute([$orderId, $amount, $status->value, date('c')]);
    }
}
