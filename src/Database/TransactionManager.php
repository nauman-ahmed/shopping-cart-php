<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use Throwable;

/**
 * Runs a piece of work inside one database transaction:
 * everything is saved (commit), or nothing is (rollback).
 */
final class TransactionManager
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function run(callable $work): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $work();
            $this->pdo->commit();

            return $result;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e; // re-throw so the caller still sees the original error
        }
    }
}
