<?php

declare(strict_types=1);

namespace App\Shared\Domain;

final class InvalidQuantity extends DomainException
{
    public function __construct(int $value)
    {
        parent::__construct("Quantity must be positive, got $value");
    }
}
