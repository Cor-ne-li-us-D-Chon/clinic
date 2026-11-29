<?php
/**
 * Guest Middleware
 * Redirects already-logged-in users away from auth pages (login, register)
 */
class GuestMiddleware
{
    public function handle(array $params = []): void
    {
        if (Session::isLoggedIn()) {
            redirect(BASE_URL . '/dashboard');
        }
    }
}
