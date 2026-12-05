<?php

declare(strict_types=1);

namespace App\Shared\Domain;

use InvalidArgumentException;

/**
 * Value object: an amount of money in minor units (cents) + currency.
 * - Immutable: add() returns a NEW Money, the old one never changes.
 * - Compared by value: two Money(500, EUR) are equal, there is no id.
 * - Protects itself: no negative amounts, no mixing currencies.
 */
final readonly class Money
{
    private function __construct(
        public int $cents,
        public string $currency,
    ) {
        if ($cents < 0) {
            throw new InvalidArgumentException('Money cannot be negative');
        }
    }

    public static function eur(int $cents): self
    {
        return new self($cents, 'EUR');
    }

    public static function zero(): self
    {
        return self::eur(0);
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents + $other->cents, $this->currency);
    }

    public function multiply(int $factor): self
    {
        return new self($this->cents * $factor, $this->currency);
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents && $this->currency === $other->currency;
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException("Cannot add {$other->currency} to {$this->currency}");
        }
    }
}
