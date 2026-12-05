<?php

declare(strict_types=1);

namespace Tests\Unit\Shared;

use App\Shared\InvalidQuantity;
use App\Shared\Money;
use App\Shared\Quantity;
use App\Shared\Totals;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class QuantityAndTotalsTest extends TestCase
{
    #[TestWith([0])]
    #[TestWith([-3])]
    public function testQuantityMustBePositive(int $value): void
    {
        $this->expectException(InvalidQuantity::class);
        new Quantity($value);
    }

    public function testQuantityAdd(): void
    {
        self::assertSame(5, (new Quantity(2))->add(new Quantity(3))->value);
    }

    public function testTotalsForDesignExample(): void
    {
        $totals = Totals::forLines([Money::eur(99900), Money::eur(5000)]);

        self::assertSame(104900, $totals->subtotal->cents);
        self::assertSame(500, $totals->shipping->cents);
        self::assertSame(105400, $totals->total->cents);
    }

    public function testNoShippingWithoutLines(): void
    {
        self::assertSame(0, Totals::forLines([])->total->cents);
    }
}
