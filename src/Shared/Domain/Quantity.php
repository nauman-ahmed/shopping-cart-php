<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * Value object: a positive number of units.
 * If you hold a Quantity, it is valid. No other code has to check "> 0" again.
 */
final readonly class Quantity
{
    public function __construct(public int $value)
    {
        if ($value <= 0) {
            throw new InvalidQuantity($value);
        }
    }

    public function add(self $other): self
    {
        return new self($this->value + $other->value);
    }

    public function isGreaterThan(int $units): bool
    {
        return $this->value > $units;
    }
}
