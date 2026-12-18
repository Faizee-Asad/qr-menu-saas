<?php
declare(strict_types=1);

/**
 * Lightweight Custom Router
 * Supports REST verbs, named route parameters ({slug}, {id}), and middleware.
 */
final class Router
{
    /** @var array<int, array{method: string, pattern: string, regex: string, params: array<int, string>, handler: callable|array, middleware: array}> */
    private array $routes = [];

    public function get(string $pattern, callable|array $handler, array $middleware = []): self
    {
        return $this->add('GET', $pattern, $handler, $middleware);
    }

    public function post(string $pattern, callable|array $handler, array $middleware = []): self
    {
        return $this->add('POST', $pattern, $handler, $middleware);
    }

    public function put(string $pattern, callable|array $handler, array $middleware = []): self
    {
        return $this->add('PUT', $pattern, $handler, $middleware);
    }

    public function delete(string $pattern, callable|array $handler, array $middleware = []): self
    {
        return $this->add('DELETE', $pattern, $handler, $middleware);
    }

    public function add(string $method, string $pattern, callable|array $handler, array $middleware = []): self
    {
        $normalized = $this->normalizePath($pattern);
        $params = [];

        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $matches) use (&$params): string {
            $params[] = $matches[1];
            return '([^/]+)';
        }, $normalized);

        $this->routes[] = [
            'method'     => strtoupper($method),
            'pattern'    => $normalized,
            'regex'      => '#^' . $regex . '$#',
            'params'     => $params,
            'handler'    => $handler,
            'middleware' => $middleware,
        ];

        return $this;
    }

    /**
     * Dispatch the current HTTP request to a matching route.
     */
    public function dispatch(string $method, string $uriPath): void
    {
        $method = $this->resolveMethod($method);
        $path   = $this->normalizePath($uriPath);

        // Support HEAD requests via GET routes
        $matchMethod = $method === 'HEAD' ? 'GET' : $method;

        foreach ($this->routes as $route) {
            if ($route['method'] !== $matchMethod) {
                continue;
            }

            if (preg_match($route['regex'], $path, $matches)) {
                array_shift($matches);
                $params = [];
                foreach ($route['params'] as $index => $name) {
                    $params[$name] = urldecode($matches[$index] ?? '');
                }

                // Execute route middleware in order
                foreach ($route['middleware'] as $middlewareClass) {
                    $middleware = is_object($middlewareClass) ? $middlewareClass : new $middlewareClass();
                    $middleware->handle($params);
                }

                $this->invokeHandler($route['handler'], $params);
                return;
            }
        }

        abort(404, 'The page you are looking for could not be found.');
    }

    private function invokeHandler(callable|array $handler, array $params): void
    {
        if (is_array($handler) && count($handler) === 2) {
            [$controllerClass, $action] = $handler;
            $controller = is_object($controllerClass) ? $controllerClass : new $controllerClass();
            $controller->$action($params);
            return;
        }

        call_user_func($handler, $params);
    }

    private function resolveMethod(string $method): string
    {
        $upper = strtoupper($method);
        if ($upper === 'POST' && isset($_POST['_method'])) {
            $spoofed = strtoupper(trim((string) $_POST['_method']));
            if (in_array($spoofed, ['PUT', 'DELETE', 'PATCH'], true)) {
                return $spoofed;
            }
        }
        return $upper;
    }

    private function normalizePath(string $path): string
    {
        $trimmed = '/' . trim($path, '/');
        return $trimmed === '/' ? '/' : rtrim($trimmed, '/');
    }
}
