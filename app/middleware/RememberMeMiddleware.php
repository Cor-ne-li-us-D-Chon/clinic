<?php
/**
 * Remember Me Middleware
 * Called from bootstrap to auto-login via remember_token cookie
 */
class RememberMeMiddleware
{
    public static function handle(): void
    {
        // Already logged in
        if (Session::isLoggedIn()) {
            return;
        }

        $token = $_COOKIE['remember_token'] ?? '';
        if (empty($token)) {
            return;
        }

        try {
            $user = Database::selectOne(
                "SELECT u.*, r.slug AS role_slug, r.name AS role_name
                 FROM users u JOIN roles r ON u.role_id = r.id
                 WHERE u.remember_token = ? AND u.status = 'active' AND u.deleted_at IS NULL",
                [$token]
            );

            if ($user) {
                Session::regenerate();
                Session::setUser($user);
                Database::update(
                    "UPDATE users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?",
                    [$_SERVER['REMOTE_ADDR'] ?? '', $user['id']]
                );
            } else {
                // Invalid token — clear cookie
                setcookie('remember_token', '', time() - 3600, '/', '', false, true);
            }
        } catch (Throwable $e) {
            // Silently fail — DB not yet available
        }
    }
}
