<?php

declare(strict_types=1);

namespace App\Cart\UI\Request;

/** JSON body of PATCH /cart/items/{id}. */
final readonly class ChangeQuantityRequest
{
    public function __construct(
        public int $quantity,
    ) {
    }
}
