<?php

declare(strict_types=1);

namespace App\Http;

final class Router
{
    /** @var list<array{method: string, pattern: string, handler: callable, roles: ?list<string>}> */
    private array $routes = [];

    /** @param ?list<string> $roles Null means public; empty list means any logged-in role. */
    public function add(string $method, string $pattern, callable $handler, ?array $roles = []): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => '#^' . $pattern . '$#',
            'handler' => $handler,
            'roles' => $roles,
        ];
    }

    /** @param ?array{id: int, role: string, full_name: string} $user */
    public function dispatch(
        Request $request,
        ?array $user,
        callable $onUnauthenticated,
        callable $onForbidden,
        callable $onNotFound
    ): Response {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method) {
                continue;
            }
            if (preg_match($route['pattern'], $request->path, $matches) !== 1) {
                continue;
            }

            if ($route['roles'] !== null) {
                if ($user === null) {
                    return $onUnauthenticated($request);
                }
                if ($route['roles'] !== [] && !in_array($user['role'], $route['roles'], true)) {
                    return $onForbidden($request);
                }
            }

            array_shift($matches);
            $args = array_map(
                static fn (string $m): int|string => ctype_digit($m) ? (int) $m : $m,
                $matches
            );

            return ($route['handler'])($request, ...$args);
        }

        return $onNotFound($request);
    }
}
