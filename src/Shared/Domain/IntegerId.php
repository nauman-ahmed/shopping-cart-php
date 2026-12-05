<?php

declare(strict_types=1);

namespace App\Shared\Domain;

use InvalidArgumentException;

/**
 * Base for typed ids. With typed ids you cannot pass an OrderId where a ProductId
 * is expected: PHP throws a TypeError instead of silently using the wrong number.
 */
abstract readonly class IntegerId
{
    final public function __construct(public int $value)
    {
        if ($value <= 0) {
            throw new InvalidArgumentException(static::class . " must be positive, got $value");
        }
    }

    public function equals(self $other): bool
    {
        return $other instanceof static && $other->value === $this->value;
    }
}
