<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exception\NotFoundException;
use App\Http\JsonResponse;
use App\Http\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function testMatchesPathWithIdAndCastsItToInt(): void
    {
        $router = new Router();
        $router->add('PATCH', '/cart/items/{id}', static fn () => new JsonResponse(200));

        $route = $router->match('PATCH', '/cart/items/42');

        self::assertSame(['id' => 42], $route['params']);
        self::assertFalse($route['public']);
    }

    public function testMethodMustMatch(): void
    {
        $router = new Router();
        $router->add('GET', '/cart', static fn () => new JsonResponse(200));

        $this->expectException(NotFoundException::class);
        $router->match('POST', '/cart');
    }

    public function testIdMustBeNumeric(): void
    {
        $router = new Router();
        $router->add('GET', '/orders/{id}', static fn () => new JsonResponse(200));

        $this->expectException(NotFoundException::class);
        $router->match('GET', '/orders/abc');
    }
}
