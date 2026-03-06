<?php

class Router {
    private array $routes = [];

    // ── Register routes ───────────────────────────────────────────────────────
    public function get(string $path, array $handler, array $middleware = []): void {
        $this->addRoute('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array $handler, array $middleware = []): void {
        $this->addRoute('POST', $path, $handler, $middleware);
    }

    public function put(string $path, array $handler, array $middleware = []): void {
        $this->addRoute('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, array $handler, array $middleware = []): void {
        $this->addRoute('DELETE', $path, $handler, $middleware);
    }

    public function patch(string $path, array $handler, array $middleware = []): void {
        $this->addRoute('PATCH', $path, $handler, $middleware);
    }

    private function addRoute(string $method, string $path, array $handler, array $middleware): void {
        // Convert /path/{id}/sub → regex: /path/([^/]+)/sub
        $pattern = preg_replace('/\{[^}]+\}/', '([^/]+)', $path);
        $pattern = '#^' . $pattern . '$#';

        // Extract param names from {name} placeholders
        preg_match_all('/\{([^}]+)\}/', $path, $paramNames);

        $this->routes[] = [
            'method'     => $method,
            'path'       => $path,
            'pattern'    => $pattern,
            'paramNames' => $paramNames[1],
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    // ── Dispatch ──────────────────────────────────────────────────────────────
    public function dispatch(string $method, string $uri): void {
        $method = strtoupper($method);

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;

            // Try to match URI against route pattern
            if (!preg_match($route['pattern'], $uri, $matches)) continue;

            // Build named params array from matched groups
            array_shift($matches); // remove full match
            $params = [];
            foreach ($route['paramNames'] as $i => $name) {
                $params[$name] = $matches[$i] ?? null;
            }

            // ── Run middleware chain, passing payload forward ─────────────
            $payload = [];
            foreach ($route['middleware'] as $middlewareClass) {
                if (method_exists($middlewareClass, 'handle')) {
                    $result = $middlewareClass::handle($payload);
                    if (is_array($result)) {
                        $payload = array_merge($payload, $result);
                    }
                }
            }

           $GLOBALS['auth_user']   = $payload;
           $GLOBALS['tenant_plan'] = $payload['plan'] ?? 'free';

            // ── Call controller method ────────────────────────────────────
            // ── Call controller method ────────────────────────────────────────────
            [$controllerClass, $action] = $route['handler'];
            $controller = new $controllerClass();
            $controller->setPayload($payload);  // ← inject payload into controller
            $controller->$action($params);      // ← only pass $params, not $payload
            // [$controllerClass, $action] = $route['handler'];
            // $controller = new $controllerClass();
            // $controller->$action($params, $payload);
            // return;
        }

        // No route matched
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Route not found']);
    }
}
