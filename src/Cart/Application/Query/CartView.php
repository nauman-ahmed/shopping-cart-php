<?php

declare(strict_types=1);

namespace App\Cart\Application\Query;

use App\Shared\Domain\Totals;

final readonly class CartView
{
    /** @param list<CartItemView> $items */
    public function __construct(
        public int $cartId,
        public array $items,
    ) {
    }

    public function totals(): Totals
    {
        return Totals::forLines(array_map(static fn (CartItemView $i) => $i->lineTotal(), $this->items));
    }
}
