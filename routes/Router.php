<?php
/**
 * HTTP Router
 * Supports GET, POST, PUT, PATCH, DELETE methods with middleware
 */
class Router
{
    /** @var array */
    private array $routes = [];

    /** @var array */
    private array $groupMiddleware = [];

    /** @var string */
    private string $groupPrefix = '';

    /** @var array */
    private array $namedRoutes = [];

    // ─── Route Registration ───────────────────────────────────────────────────

    public function get(string $uri, $action, string $name = ''): self
    {
        return $this->addRoute('GET', $uri, $action, $name);
    }

    public function post(string $uri, $action, string $name = ''): self
    {
        return $this->addRoute('POST', $uri, $action, $name);
    }

    public function put(string $uri, $action, string $name = ''): self
    {
        return $this->addRoute('PUT', $uri, $action, $name);
    }

    public function patch(string $uri, $action, string $name = ''): self
    {
        return $this->addRoute('PATCH', $uri, $action, $name);
    }

    public function delete(string $uri, $action, string $name = ''): self
    {
        return $this->addRoute('DELETE', $uri, $action, $name);
    }

    /**
     * Group routes with shared prefix and/or middleware
     */
    public function group(array $options, callable $callback): void
    {
        $previousPrefix     = $this->groupPrefix;
        $previousMiddleware = $this->groupMiddleware;

        $this->groupPrefix     = $previousPrefix . ($options['prefix'] ?? '');
        $this->groupMiddleware = array_merge(
            $previousMiddleware,
            isset($options['middleware']) ? (array) $options['middleware'] : []
        );

        $callback($this);

        $this->groupPrefix     = $previousPrefix;
        $this->groupMiddleware = $previousMiddleware;
    }

    /**
     * Add a route to the registry
     */
    private function addRoute(string $method, string $uri, $action, string $name): self
    {
        $uri = '/' . trim($this->groupPrefix . '/' . trim($uri, '/'), '/');

        $route = [
            'method'     => $method,
            'uri'        => $uri,
            'action'     => $action,
            'middleware' => $this->groupMiddleware,
            'pattern'    => $this->buildPattern($uri),
            'params'     => [],
        ];

        $this->routes[] = $route;

        if ($name) {
            $this->namedRoutes[$name] = $uri;
        }

        return $this;
    }

    /**
     * Convert route URI to regex pattern
     */
    private function buildPattern(string $uri): string
    {
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '([^/]+)', $uri);
        return '#^' . $pattern . '$#';
    }

    // ─── Dispatch ─────────────────────────────────────────────────────────────

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri    = $this->getRequestUri();

        // Support method override via hidden input or header
        if ($method === 'POST') {
            $override = $_POST['_method'] ?? $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? null;
            if ($override && in_array(strtoupper($override), ['PUT', 'PATCH', 'DELETE'])) {
                $method = strtoupper($override);
            }
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['pattern'], $uri, $matches)) {
                array_shift($matches); // Remove full match

                // Run middleware stack
                foreach ($route['middleware'] as $mw) {
                    $this->runMiddleware($mw);
                }

                // Execute action
                $this->runAction($route['action'], $matches);
                return;
            }
        }

        // 404 Not Found
        $this->handle404();
    }

    /**
     * Execute a middleware
     */
    private function runMiddleware(string $middleware): void
    {
        $parts      = explode(':', $middleware, 2);
        $className  = $parts[0];
        $parameters = isset($parts[1]) ? explode(',', $parts[1]) : [];

        $map = [
            'auth'         => AuthMiddleware::class,
            'role'         => RoleMiddleware::class,
            'csrf'         => CsrfMiddleware::class,
            'guest'        => GuestMiddleware::class,
            'portal_auth'  => PatientAuthMiddleware::class,
            'portal_guest' => PatientGuestMiddleware::class,
        ];

        $class = $map[$className] ?? $className;

        if (class_exists($class)) {
            (new $class())->handle($parameters);
        }
    }

    /**
     * Execute the route action (controller@method or Closure)
     */
    private function runAction($action, array $params): void
    {
        if (is_callable($action)) {
            call_user_func_array($action, $params);
            return;
        }

        if (is_string($action)) {
            [$controller, $method] = explode('@', $action);

            $controllerFile = APP_PATH . '/controllers/' . $controller . '.php';
            if (file_exists($controllerFile)) {
                require_once $controllerFile;
            }

            if (!class_exists($controller)) {
                throw new RuntimeException("Controller [{$controller}] not found.");
            }

            $instance = new $controller();

            if (!method_exists($instance, $method)) {
                throw new RuntimeException("Method [{$method}] not found in [{$controller}].");
            }

            call_user_func_array([$instance, $method], $params);
        }
    }

    /**
     * Get clean request URI (strip base path and query string)
     */
    private function getRequestUri(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';

        // Strip query string
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }

        // Strip base path (subfolder installs)
        $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
        if ($scriptDir !== '/' && strpos($uri, $scriptDir) === 0) {
            $uri = substr($uri, strlen($scriptDir));
        }

        $uri = '/' . trim($uri, '/');
        return $uri === '' ? '/' : $uri;
    }

    /**
     * Generate URL for a named route
     */
    public function route(string $name, array $params = []): string
    {
        if (!isset($this->namedRoutes[$name])) {
            throw new InvalidArgumentException("Named route [{$name}] not defined.");
        }

        $uri = $this->namedRoutes[$name];

        foreach ($params as $key => $value) {
            $uri = str_replace('{' . $key . '}', $value, $uri);
        }

        return BASE_URL . $uri;
    }

    /**
     * Handle 404 not found
     */
    private function handle404(): void
    {
        http_response_code(404);
        if (file_exists(VIEWS_PATH . '/errors/404.php')) {
            require VIEWS_PATH . '/errors/404.php';
        } else {
            echo '<h1>404 - Page Not Found</h1>';
        }
    }
}
