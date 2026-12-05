<?php

declare(strict_types=1);

namespace App\Inventory\Domain;

use App\Shared\Domain\DomainException;
use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;

final class InsufficientStock extends DomainException
{
    public function __construct(
        public readonly ProductId $productId,
        public readonly Quantity $requested,
        public readonly int $available,
    ) {
        parent::__construct("Only $available units are available.");
    }

    public function context(): array
    {
        return [
            'productId' => $this->productId->value,
            'requestedQuantity' => $this->requested->value,
            'availableQuantity' => $this->available,
        ];
    }
}
