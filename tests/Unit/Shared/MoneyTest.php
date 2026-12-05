<?php

declare(strict_types=1);

namespace Tests\Unit\Shared;

use App\Shared\Domain\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testAddReturnsNewObjectAndKeepsOriginal(): void
    {
        $five = Money::eur(500);
        $sum = $five->add(Money::eur(250));

        self::assertSame(750, $sum->cents);
        self::assertSame(500, $five->cents); // immutable
    }

    public function testMultiply(): void
    {
        self::assertTrue(Money::eur(2500)->multiply(2)->equals(Money::eur(5000)));
    }

    public function testComparedByValue(): void
    {
        self::assertTrue(Money::eur(100)->equals(Money::eur(100)));
        self::assertFalse(Money::eur(100)->equals(Money::eur(101)));
    }

    public function testCannotBeNegative(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::eur(-1);
    }
}
