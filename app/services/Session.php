<?php
/**
 * Session Service
 * Secure session management with timeout, flash messages, and regeneration
 */
class Session
{
    private static bool $started = false;

    /**
     * Start the session with secure configuration
     */
    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }

        $cfg = [
            'name'            => env('SESSION_NAME',     'clinic_session'),
            'lifetime'        => (int) env('SESSION_LIFETIME', 120) * 60,
            'secure'          => (bool) env('SESSION_SECURE',  false),
            'httponly'        => true,
            'samesite'        => 'Lax',
            'use_strict_mode' => true,
        ];

        session_name($cfg['name']);
        session_set_cookie_params([
            'lifetime' => $cfg['lifetime'],
            'path'     => '/',
            'domain'   => '',
            'secure'   => $cfg['secure'],
            'httponly' => $cfg['httponly'],
            'samesite' => $cfg['samesite'],
        ]);

        session_start();
        self::$started = true;

        // Check session timeout
        self::checkTimeout();
    }

    /**
     * Check if the session has timed out due to inactivity
     */
    private static function checkTimeout(): void
    {
        $timeout = (int) env('SESSION_LIFETIME', 120) * 60;

        if (isset($_SESSION['_last_activity'])) {
            if ((time() - $_SESSION['_last_activity']) > $timeout) {
                self::destroy();
                return;
            }
        }

        $_SESSION['_last_activity'] = time();
    }

    // ─── Core Accessors ───────────────────────────────────────────────────────

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function all(): array
    {
        return $_SESSION;
    }

    // ─── Auth Helpers ─────────────────────────────────────────────────────────

    public static function setUser(array $user): void
    {
        self::set('auth_user', $user);
        self::set('auth_user_id', $user['id']);
        self::set('auth_role_id', $user['role_id']);
        self::set('auth_role',    $user['role_slug'] ?? '');
    }

    public static function getUser(): ?array
    {
        return self::get('auth_user');
    }

    public static function getUserId(): ?int
    {
        $id = self::get('auth_user_id');
        return $id ? (int) $id : null;
    }

    public static function getUserRole(): string
    {
        return self::get('auth_role', '');
    }

    public static function getUserRoleId(): ?int
    {
        $id = self::get('auth_role_id');
        return $id ? (int) $id : null;
    }

    public static function isLoggedIn(): bool
    {
        return self::has('auth_user_id');
    }

    public static function logout(): void
    {
        self::remove('auth_user');
        self::remove('auth_user_id');
        self::remove('auth_role_id');
        self::remove('auth_role');
        self::remove('_last_activity');
    }

    // ─── Flash Messages ───────────────────────────────────────────────────────

    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }

    public static function getFlash(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    public static function hasFlash(string $key): bool
    {
        return isset($_SESSION['_flash'][$key]);
    }

    // ─── Input Old Values (for form repopulation) ─────────────────────────────

    public static function flashInput(array $input): void
    {
        // Remove sensitive fields
        unset($input['password'], $input['password_confirmation'], $input['_token']);
        self::flash('_old_input', $input);
    }

    public static function old(string $key, mixed $default = ''): mixed
    {
        $old = $_SESSION['_flash']['_old_input'] ?? [];
        return $old[$key] ?? $default;
    }

    // ─── CSRF Token ───────────────────────────────────────────────────────────

    public static function setCsrfToken(string $token): void
    {
        self::set('_csrf_token', $token);
    }

    public static function getCsrfToken(): ?string
    {
        return self::get('_csrf_token');
    }

    // ─── Session Management ───────────────────────────────────────────────────

    public static function regenerate(bool $deleteOld = true): void
    {
        session_regenerate_id($deleteOld);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        self::$started = false;
    }

    public static function id(): string
    {
        return session_id();
    }
}
