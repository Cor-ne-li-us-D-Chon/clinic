<?php
/**
 * Authentication Middleware
 * Ensures the user is logged in before accessing protected routes
 */
class AuthMiddleware
{
    public function handle(array $params = []): void
    {
        if (!Session::isLoggedIn()) {
            Session::flash('_redirect_after_login', $_SERVER['REQUEST_URI'] ?? '/dashboard');
            Flash::warning('Please log in to continue.');
            redirect(BASE_URL . '/login');
        }

        // Refresh user data from DB on each request to catch deactivated accounts
        $userId = Session::getUserId();
        if ($userId) {
            $user = Database::selectOne(
                "SELECT u.*, r.slug AS role_slug, r.name AS role_name
                 FROM users u
                 JOIN roles r ON u.role_id = r.id
                 WHERE u.id = ? AND u.status = 'active' AND u.deleted_at IS NULL",
                [$userId]
            );

            if (!$user) {
                Session::destroy();
                Flash::error('Your account has been deactivated. Please contact the administrator.');
                redirect(BASE_URL . '/login');
            }

            // Update session with fresh data
            Session::setUser($user);
        }
    }
}
