<?php

declare(strict_types=1);

namespace Tests\Unit\Cart;

use App\Cart\Cart;
use App\Cart\CartItem;
use App\Cart\CartItemNotFound;
use App\Cart\CartStatus;
use App\Cart\EmptyCart;
use App\Catalog\Product;
use App\Shared\Money;
use App\Shared\Quantity;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * Pure business rules: no database, no HTTP, runs in milliseconds.
 */
final class CartTest extends TestCase
{
    private Product $mouse;
    private Product $laptop;

    protected function setUp(): void
    {
        $this->mouse = new Product(101, 'Wireless Mouse', Money::eur(2500));
        $this->laptop = new Product(102, 'Laptop', Money::eur(99900));
    }

    public function testAddingSameProductTwiceMergesIntoOneLine(): void
    {
        $cart = Cart::open(25);
        $cart->addProduct($this->mouse, new Quantity(2));
        $cart->addProduct($this->mouse, new Quantity(1));

        self::assertCount(1, $cart->items());
        self::assertSame(3, $cart->items()[0]->quantity()->value);
    }

    public function testTotalsMatchTheDesignExample(): void
    {
        $cart = Cart::open(25);
        $cart->addProduct($this->laptop, new Quantity(1));
        $cart->addProduct($this->mouse, new Quantity(2));

        self::assertSame(105400, $cart->totals()->total->cents);
    }

    public function testChangeQuantityOfUnknownItemThrows(): void
    {
        $this->expectException(CartItemNotFound::class);
        Cart::open(25)->changeQuantity(999, new Quantity(1));
    }

    public function testChangeQuantitySetsAbsoluteValue(): void
    {
        $cart = $this->savedCartWithMouse(quantity: 5);

        $cart->changeQuantity(501, new Quantity(3));

        self::assertSame(3, $cart->items()[0]->quantity()->value);
    }

    public function testRemoveUnknownItemIsANoOp(): void
    {
        $cart = $this->savedCartWithMouse(quantity: 1);

        $cart->removeItem(999);

        self::assertCount(1, $cart->items());
    }

    public function testEmptyCartCannotCheckOut(): void
    {
        $this->expectException(EmptyCart::class);
        Cart::open(25)->checkOut();
    }

    public function testCheckedOutCartCannotBeChanged(): void
    {
        $cart = Cart::open(25);
        $cart->addProduct($this->mouse, new Quantity(1));
        $cart->checkOut();

        self::assertSame(CartStatus::CheckedOut, $cart->status());
        $this->expectException(LogicException::class);
        $cart->addProduct($this->mouse, new Quantity(1));
    }

    private function savedCartWithMouse(int $quantity): Cart
    {
        $item = new CartItem(501, 101, 'Wireless Mouse', Money::eur(2500), new Quantity($quantity));

        return Cart::reconstitute(201, 25, CartStatus::Active, [$item]);
    }
}
