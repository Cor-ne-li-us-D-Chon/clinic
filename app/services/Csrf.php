<?php
/**
 * CSRF Protection Service
 * Generates and validates CSRF tokens to prevent cross-site request forgery
 */
class Csrf
{
    private const TOKEN_KEY = '_csrf_token';
    private const EXPIRY_KEY = '_csrf_expiry';

    /**
     * Initialize – generate token if not set or expired
     */
    public static function init(): void
    {
        $expiry = (int) env('CSRF_TOKEN_EXPIRY', 3600);

        if (
            !Session::has(self::TOKEN_KEY) ||
            (Session::get(self::EXPIRY_KEY, 0) < time())
        ) {
            self::regenerate();
        }
    }

    /**
     * Generate a new CSRF token
     */
    public static function regenerate(): void
    {
        $token  = bin2hex(random_bytes(32));
        $expiry = time() + (int) env('CSRF_TOKEN_EXPIRY', 3600);

        Session::set(self::TOKEN_KEY,  $token);
        Session::set(self::EXPIRY_KEY, $expiry);
    }

    /**
     * Get the current CSRF token
     */
    public static function token(): string
    {
        return Session::get(self::TOKEN_KEY, '');
    }

    /**
     * Render a hidden input field with the CSRF token
     */
    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . htmlspecialchars(self::token()) . '">';
    }

    /**
     * Validate the token from POST/headers
     */
    public static function verify(): bool
    {
        $submitted = $_POST['_token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? $_SERVER['HTTP_X_XSRF_TOKEN']
            ?? '';

        if (empty($submitted)) {
            return false;
        }

        $stored = Session::get(self::TOKEN_KEY, '');

        // Use hash_equals to prevent timing attacks
        return !empty($stored) && hash_equals($stored, $submitted);
    }

    /**
     * Validate and throw on failure (for use in middleware)
     */
    public static function validate(): void
    {
        if (!self::verify()) {
            http_response_code(419);
            Flash::error('Your session has expired. Please try again.');

            if (isAjax()) {
                jsonResponse(['error' => 'CSRF token mismatch.'], 419);
            }

            redirect(previousUrl());
        }
    }
}
