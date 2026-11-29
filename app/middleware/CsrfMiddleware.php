<?php
/**
 * CSRF Middleware
 * Validates the CSRF token on all state-changing (POST/PUT/PATCH/DELETE) requests
 */
class CsrfMiddleware
{
    /** Routes exempt from CSRF validation (e.g. webhooks) */
    private array $except = [
        '/api/webhook',
        '/node/callback',
    ];

    public function handle(array $params = []): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        // Only validate non-GET requests
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'])) {
            return;
        }

        // Skip exempt routes
        $uri = trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
        foreach ($this->except as $pattern) {
            if (str_contains($uri, trim($pattern, '/'))) {
                return;
            }
        }

        Csrf::validate();
    }
}
