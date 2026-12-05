<?php

declare(strict_types=1);

namespace App\Cart\Application\EventHandler;

use App\Cart\Domain\CartRepository;
use App\Ordering\Domain\Event\OrderPlaced;
use App\Shared\Domain\CustomerId;

/**
 * Reacts to the Ordering module's OrderPlaced event: the customer's cart is done.
 * Ordering doesn't know this handler exists. It just announced what happened.
 */
final class CheckOutCartWhenOrderPlaced
{
    public function __construct(private readonly CartRepository $carts)
    {
    }

    public function __invoke(OrderPlaced $event): void
    {
        $cart = $this->carts->activeCartFor(new CustomerId($event->customerId));
        if ($cart === null) {
            return; // nothing to close
        }
        $cart->checkOut();
        $this->carts->save($cart);
    }
}
