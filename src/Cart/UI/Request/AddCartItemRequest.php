<?php

declare(strict_types=1);

namespace App\Cart\UI\Request;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * JSON body of POST /cart/items, filled by #[MapRequestPayload].
 * It checks the SHAPE of the input (types, positive id). The business rule
 * "quantity must be positive" stays in the domain (Quantity value object).
 */
final readonly class AddCartItemRequest
{
    public function __construct(
        #[Assert\Positive]
        public int $productId,
        public int $quantity,
    ) {
    }
}
