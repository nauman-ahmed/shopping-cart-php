<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * Base class for business rule violations ("not enough stock", "order already paid").
 * It knows NOTHING about HTTP. The Http\ExceptionMapper decides the status code.
 */
abstract class DomainException extends \DomainException
{
    /**
     * Extra facts about the problem, e.g. which product and how many are left.
     *
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return [];
    }
}
