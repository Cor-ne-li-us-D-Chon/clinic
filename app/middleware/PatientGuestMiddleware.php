<?php
/**
 * Patient Guest Middleware
 * Redirects already-logged-in portal patients away from auth pages (login, register).
 */
class PatientGuestMiddleware
{
    public function handle(array $params = []): void
    {
        if (Session::has('portal_account_id')) {
            redirect(BASE_URL . '/portal/dashboard');
        }
    }
}
