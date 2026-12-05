<?php

declare(strict_types=1);

namespace App\Shared\Application;

/**
 * Port: the application layer needs "do this atomically", but it doesn't care HOW.
 * Infrastructure provides PdoTransactionManager; tests can run the callable directly.
 */
interface TransactionManager
{
    /**
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function run(callable $work): mixed;
}
