<?php

declare(strict_types=1);

namespace App\Core;

class Router
{
    /** @var array<int, array{method: string, compiled: string, handler: array|callable, middleware: array}> */
    private array $routes = [];

    /** @var array<int, array{middleware: array}> */
    private array $groupStack = [];

    /** @var array<string, callable> custom named middleware */
    private array $middlewareMap = [];

    public function middleware(string $name, callable $handler): void
    {
        $this->middlewareMap[$name] = $handler;
    }

    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = $attributes;
        $callback($this);
        array_pop($this->groupStack);
    }

    public function get(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->add('GET', $pattern, $handler, $middleware);
    }

    public function post(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->add('POST', $pattern, $handler, $middleware);
    }

    public function put(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->add('PUT', $pattern, $handler, $middleware);
    }

    public function delete(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->add('DELETE', $pattern, $handler, $middleware);
    }

    public function any(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->add('*', $pattern, $handler, $middleware);
    }

    public function add(string $method, string $pattern, array|callable $handler, array $middleware = []): void
    {
        $merged = [];

        foreach ($this->groupStack as $group) {
            $merged = array_merge($merged, $group['middleware'] ?? []);
        }

        $merged = array_merge($merged, $middleware);

        $this->routes[] = [
            'method' => strtoupper($method),
            'compiled' => $this->compile($pattern),
            'handler' => $handler,
            'middleware' => array_values(array_unique($merged)),
        ];
    }

public function dispatch(Request $request): void
{
    $path = $request->path();

    foreach ($this->routes as $route) {
        if ($route['method'] !== '*' && $route['method'] !== $request->method()) {
            continue;
        }

        if (!preg_match($route['compiled'], $path, $matches)) {
            continue;
        }

        // Named route parameters only (string keys)
        $params = array_values(array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));

        // Cast numeric params (e.g. {id}) to int so `int $id` type hints work.
        $params = array_map(
            static fn (string $p): mixed => ctype_digit($p) ? (int) $p : $p,
            $params
        );

        $core = function (Request $req) use ($route, $params): mixed {
            $handler = $route['handler'];

            if (is_array($handler)) {
                [$class, $action] = $handler;
                $controller = new $class();

                return $controller->{$action}($req, ...$params);
            }

            return $handler($req, ...$params);
        };

        $pipeline = array_reduce(
            array_reverse($route['middleware']),
            fn (callable $next, string|callable $mw): callable => fn (Request $req): mixed => $this->runMiddleware($mw, $req, $next),
            $core
        );

        $result = $pipeline($request);

        if (is_string($result)) {
            echo $result;
        }

        return;
    }

    abort(404, 'Page not found.');
}

    private function runMiddleware(string|callable $middleware, Request $request, callable $next): mixed
    {
        if (is_callable($middleware)) {
            return $middleware($request, $next);
        }

        if (isset($this->middlewareMap[$middleware])) {
            return ($this->middlewareMap[$middleware])($request, $next);
        }

        $builtin = [
            'auth' => static function (Request $req, callable $next): mixed {
                if (Auth::check()) {
                    return $next($req);
                }

                return redirect('/login');
            },
            'guest' => static function (Request $req, callable $next): mixed {
                if (Auth::check()) {
                    return redirect('/dashboard');
                }

                return $next($req);
            },
            'admin' => static function (Request $req, callable $next): mixed {
                if (Auth::isAdmin()) {
                    return $next($req);
                }

                return redirect('/dashboard');
            },
            'manager' => static function (Request $req, callable $next): mixed {
                if (Auth::isManagerOrAdmin()) {
                    return $next($req);
                }

                return redirect('/pos');
            },
            'csrf' => static function (Request $req, callable $next): mixed {
                if (Csrf::verify($req)) {
                    return $next($req);
                }

                return abort(403, 'Session expired. Please try again.');
            },
        ];

        if (isset($builtin[$middleware])) {
            return $builtin[$middleware]($request, $next);
        }

        abort(500, "Middleware not found: $middleware");
    }

    private function compile(string $pattern): string
    {
        $pattern = preg_quote($pattern, '#');
        $pattern = preg_replace('#\\\{([a-zA-Z_][a-zA-Z0-9_]*)\\\}#', '(?P<$1>[^/]+)', $pattern);

        return '#^' . $pattern . '$#';
    }
}
