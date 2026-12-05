<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * Stock moves:  available --reserve--> reserved --confirmSale--> sold
 *                         <--release--
 */
final class InventoryRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Check and reserve in ONE atomic statement. The WHERE clause only matches
     * if there is enough stock, so two customers can never both take the last item.
     *
     * @return bool false = not enough stock (no row was changed)
     */
    public function reserve(int $productId, int $quantity): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE inventory
             SET available = available - :qty,
                 reserved  = reserved  + :qty
             WHERE product_id = :product AND available >= :qty',
        );
        $stmt->execute(['qty' => $quantity, 'product' => $productId]);

        return $stmt->rowCount() === 1;
    }

    public function confirmSale(int $productId, int $quantity): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE inventory SET reserved = reserved - :qty, sold = sold + :qty WHERE product_id = :product',
        );
        $stmt->execute(['qty' => $quantity, 'product' => $productId]);
    }

    public function release(int $productId, int $quantity): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE inventory SET reserved = reserved - :qty, available = available + :qty WHERE product_id = :product',
        );
        $stmt->execute(['qty' => $quantity, 'product' => $productId]);
    }

    public function available(int $productId): int
    {
        $stmt = $this->pdo->prepare('SELECT available FROM inventory WHERE product_id = ?');
        $stmt->execute([$productId]);

        return (int) $stmt->fetchColumn();
    }
}
