<?php

declare(strict_types=1);

namespace Tests\Unit\Shared;

use App\Shared\Domain\InvalidQuantity;
use App\Shared\Domain\Money;
use App\Shared\Domain\Quantity;
use App\Shared\Domain\Totals;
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
