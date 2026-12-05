<?php

declare(strict_types=1);

namespace App\Inventory;

use App\Shared\DomainException;

final class InsufficientStock extends DomainException
{
    public function __construct(
        public readonly int $productId,
        public readonly int $requested,
        public readonly int $available,
    ) {
        parent::__construct("Only $available units are available.");
    }

    public function context(): array
    {
        return [
            'productId' => $this->productId,
            'requestedQuantity' => $this->requested,
            'availableQuantity' => $this->available,
        ];
    }
}
