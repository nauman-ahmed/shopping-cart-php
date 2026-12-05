<?php

declare(strict_types=1);

namespace Tests\Unit\Cart;

use App\Cart\Domain\Cart;
use App\Cart\Domain\CartAlreadyCheckedOut;
use App\Cart\Domain\CartId;
use App\Cart\Domain\CartItem;
use App\Cart\Domain\CartItemId;
use App\Cart\Domain\CartItemNotFound;
use App\Cart\Domain\CartStatus;
use App\Cart\Domain\EmptyCart;
use App\Shared\Domain\CustomerId;
use App\Shared\Domain\ProductId;
use App\Shared\Domain\Quantity;
use PHPUnit\Framework\TestCase;

/**
 * Pure domain tests: no database, no HTTP, no other modules.
 */
final class CartTest extends TestCase
{
    private const int MOUSE = 101;

    private function newCart(): Cart
    {
        return Cart::open(new CartId(1), new CustomerId(25));
    }

    public function testAddingSameProductTwiceMergesIntoOneLine(): void
    {
        $cart = $this->newCart();
        $first = $cart->addProduct(new CartItemId(10), new ProductId(self::MOUSE), new Quantity(2));
        $second = $cart->addProduct(new CartItemId(11), new ProductId(self::MOUSE), new Quantity(1));

        self::assertCount(1, $cart->items());
        self::assertSame($first, $second);                // same line...
        self::assertSame(10, $second->id->value);         // ...the spare id 11 was not used
        self::assertSame(3, $second->quantity()->value);
    }

    public function testChangeQuantitySetsAbsoluteValue(): void
    {
        $cart = $this->cartWithMouse(quantity: 5);

        $cart->changeQuantity(new CartItemId(501), new Quantity(3));

        self::assertSame(3, $cart->items()[0]->quantity()->value);
    }

    public function testChangeQuantityOfUnknownItemThrows(): void
    {
        $this->expectException(CartItemNotFound::class);
        $this->newCart()->changeQuantity(new CartItemId(999), new Quantity(1));
    }

    public function testRemoveUnknownItemIsANoOp(): void
    {
        $cart = $this->cartWithMouse(quantity: 1);

        $cart->removeItem(new CartItemId(999));

        self::assertCount(1, $cart->items());
    }

    public function testEmptyCartCannotCheckOut(): void
    {
        $this->expectException(EmptyCart::class);
        $this->newCart()->checkOut();
    }

    public function testCheckedOutCartCannotBeChanged(): void
    {
        $cart = $this->cartWithMouse(quantity: 1);
        $cart->checkOut();

        self::assertSame(CartStatus::CheckedOut, $cart->status());
        $this->expectException(CartAlreadyCheckedOut::class);
        $cart->clear();
    }

    private function cartWithMouse(int $quantity): Cart
    {
        $item = new CartItem(new CartItemId(501), new ProductId(self::MOUSE), new Quantity($quantity));

        return Cart::reconstitute(new CartId(201), new CustomerId(25), CartStatus::Active, [$item]);
    }
}
