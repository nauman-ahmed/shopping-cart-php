<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure;

use PDO;
use RuntimeException;

/**
 * Hands out the next id for a table BEFORE anything is inserted, so aggregates
 * are created complete (with their id) instead of waiting for AUTOINCREMENT.
 * Same idea as PostgreSQL's nextval('orders_id_seq').
 */
final class IdSequence
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function next(string $name): int
    {
        $stmt = $this->pdo->prepare('UPDATE id_sequences SET last_value = last_value + 1 WHERE name = ? RETURNING last_value');
        $stmt->execute([$name]);
        $id = $stmt->fetchColumn();

        return $id !== false ? (int) $id : throw new RuntimeException("Unknown id sequence '$name'");
    }
}
