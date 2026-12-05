<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\PriceCalculator;
use PHPUnit\Framework\TestCase;

final class PriceCalculatorTest extends TestCase
{
    public function testDesignExample(): void
    {
        $totals = (new PriceCalculator())->totals([
            ['price' => 99900, 'quantity' => 1], // laptop
            ['price' => 2500, 'quantity' => 2],  // 2 mice
        ]);

        self::assertSame(['subtotal' => 104900, 'shipping' => 500, 'total' => 105400], $totals);
    }

    public function testEmptyCartHasNoShipping(): void
    {
        self::assertSame(['subtotal' => 0, 'shipping' => 0, 'total' => 0], (new PriceCalculator())->totals([]));
    }
}
