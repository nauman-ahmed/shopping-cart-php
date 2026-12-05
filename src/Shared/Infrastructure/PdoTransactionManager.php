<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure;

use App\Shared\Application\TransactionManager;
use PDO;
use Throwable;

/**
 * Runs a piece of work inside one database transaction:
 * everything is saved (commit), or nothing is (rollback).
 *
 * Re-entrant: if a transaction is already open (e.g. Payment's use case calls
 * Ordering's use case), the inner call simply joins the outer transaction.
 * Only the outermost run() commits or rolls back.
 */
final class PdoTransactionManager implements TransactionManager
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function run(callable $work): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $work();
        }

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
