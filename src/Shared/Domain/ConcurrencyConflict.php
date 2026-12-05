<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * Optimistic locking failed: someone else changed this record after we loaded it.
 * The client can simply retry.
 */
final class ConcurrencyConflict extends DomainException
{
    public static function for(string $what, int $id): self
    {
        return new self("$what $id was changed by another request, please retry");
    }
}
