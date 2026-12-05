<?php

declare(strict_types=1);

namespace App\Http;

use Closure;

/**
 * Very small router: "/cart/items/{id}" becomes the regex "#^/cart/items/(?<id>[1-9]\d*)$#".
 * Only positive integer {params} are supported: ids start at 1, so "/orders/0" is simply not a route.
 */
final class Router
{
    /** @var list<array{method: string, regex: string, handler: Closure, public: bool}> */
    private array $routes = [];

    /**
     * @param callable(Request, array<string, int>): JsonResponse $handler
     * @param bool $public true = no login needed
     */
    public function add(string $method, string $pattern, callable $handler, bool $public = false): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?<$1>[1-9]\d*)', $pattern) . '$#';

        $this->routes[] = [
            'method' => $method,
            'regex' => $regex,
            'handler' => Closure::fromCallable($handler),
            'public' => $public,
        ];
    }

    /**
     * @return array{handler: Closure, public: bool, params: array<string, int>}
     */
    public function match(string $method, string $path): array
    {
        foreach ($this->routes as $route) {
            if ($route['method'] === $method && preg_match($route['regex'], $path, $matches)) {
                // keep only the named groups ("id" => "5") and cast them to int
                $params = array_map('intval', array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));

                return ['handler' => $route['handler'], 'public' => $route['public'], 'params' => $params];
            }
        }

        throw HttpException::routeNotFound($method, $path);
    }
}
