<?php
/**
 * Auth Controller
 * Handles login, logout, password reset, and session management
 * Full implementation in Phase 3
 */
class AuthController extends BaseController
{
    private int $maxAttempts;
    private int    $lockoutDuration;

    public function __construct()
    {
        parent::__construct();
        $this->maxAttempts     = (int) env('MAX_LOGIN_ATTEMPTS', 5);
        $this->lockoutDuration = (int) env('LOCKOUT_DURATION', 900);
    }

    // ─── Login ────────────────────────────────────────────────────────────

    public function showLogin(): void
    {
        $this->view('auth.login', [
            'pageTitle' => 'Login',
        ], 'auth');
    }

    public function login(): void
    {
        Csrf::validate();

        $email    = trim($this->post('email', ''));
        $password = $this->post('password', '');
        $remember = $this->post('remember', false);

        // Basic validation
        if (empty($email) || empty($password)) {
            Flash::error('Email and password are required.');
            Session::flashInput(['email' => $email]);
            $this->redirect(BASE_URL . '/login');
            return;
        }

        // Check lockout
        if ($this->isLockedOut($email)) {
            $minutes = ceil($this->lockoutDuration / 60);
            Flash::error("Too many failed login attempts. Please try again in {$minutes} minutes.");
            $this->redirect(BASE_URL . '/login');
            return;
        }

        // Find user
        $user = Database::selectOne(
            "SELECT u.*, r.slug AS role_slug, r.name AS role_name
             FROM users u
             JOIN roles r ON u.role_id = r.id
             WHERE u.email = ? AND u.deleted_at IS NULL",
            [$email]
        );

        if (!$user || !verifyPassword($password, $user['password'])) {
            $this->incrementFailedAttempts($email);
            Audit::failedLogin($email);
            Flash::error('Invalid email or password.');
            Session::flashInput(['email' => $email]);
            $this->redirect(BASE_URL . '/login');
            return;
        }

        if ($user['status'] !== 'active') {
            Flash::error('Your account is inactive. Please contact the administrator.');
            $this->redirect(BASE_URL . '/login');
            return;
        }

        // Clear failed attempts
        $this->clearFailedAttempts($email);

        // Regenerate session ID to prevent fixation
        Session::regenerate();

        // Set user in session
        Session::setUser($user);

        // Remember me (30-day cookie)
        if ($remember) {
            $token = generateToken(64);
            Database::update(
                "UPDATE users SET remember_token = ?, updated_at = NOW() WHERE id = ?",
                [$token, $user['id']]
            );
            setcookie('remember_token', $token, time() + (30 * 86400), '/', '', false, true);
        }

        // Update last login
        Database::update(
            "UPDATE users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?",
            [$_SERVER['REMOTE_ADDR'] ?? '', $user['id']]
        );

        Audit::login($user['id'], $user['email']);

        Flash::success('Welcome back, ' . $user['name'] . '!');

        // Redirect to intended URL or role dashboard
        $intended = Session::getFlash('_redirect_after_login') ?? BASE_URL . '/dashboard';
        $this->redirect($intended);
    }

    // ─── Logout ───────────────────────────────────────────────────────────

    public function logout(): void
    {
        Csrf::validate();
        $userId = Session::getUserId();
        if ($userId) {
            Audit::logout($userId);
        }
        Session::destroy();
        Flash::success('You have been logged out successfully.');
        $this->redirect(BASE_URL . '/login');
    }

    // ─── Forgot Password ──────────────────────────────────────────────────

    public function showForgotPassword(): void
    {
        $this->view('auth.forgot_password', [
            'pageTitle' => 'Forgot Password',
        ], 'auth');
    }

    public function forgotPassword(): void
    {
        Csrf::validate();

        $email = trim($this->post('email', ''));

        $v = Validator::make(['email' => $email], ['email' => 'required|email']);
        if ($v->fails()) {
            Flash::error('Please enter a valid email address.');
            $this->redirect(BASE_URL . '/forgot-password');
            return;
        }

        $user = Database::selectOne(
            "SELECT * FROM users WHERE email = ? AND deleted_at IS NULL",
            [$email]
        );

        // Always show success to prevent email enumeration
        if ($user) {
            $token   = generateToken(64);
            $expires = date(DB_DATETIME_FORMAT, time() + 3600);

            Database::update(
                "UPDATE users SET reset_token = ?, reset_token_expires_at = ?, updated_at = NOW() WHERE id = ?",
                [$token, $expires, $user['id']]
            );

            Mailer::sendPasswordReset($email, $user['name'], $token);
            Audit::log('password_reset_requested', 'auth', $user['id'], ['email' => $email]);
        }

        Flash::success('If that email exists in our system, a reset link has been sent. Please check your inbox.');
        $this->redirect(BASE_URL . '/forgot-password');
    }

    // ─── Reset Password ───────────────────────────────────────────────────

    public function showResetPassword(string $token): void
    {
        $user = Database::selectOne(
            "SELECT * FROM users WHERE reset_token = ? AND reset_token_expires_at > NOW() AND deleted_at IS NULL",
            [$token]
        );

        if (!$user) {
            Flash::error('Invalid or expired reset link. Please request a new one.');
            $this->redirect(BASE_URL . '/forgot-password');
            return;
        }

        $this->view('auth.reset_password', [
            'pageTitle' => 'Reset Password',
            'token'     => $token,
        ], 'auth');
    }

    public function resetPassword(): void
    {
        Csrf::validate();

        $token    = $this->post('token', '');
        $password = $this->post('password', '');
        $confirm  = $this->post('password_confirmation', '');

        $v = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirm],
            [
                'password'              => 'required|min_length:8|strong_password|confirmed',
                'password_confirmation' => 'required',
            ]
        );

        if ($v->fails()) {
            foreach ($v->errors() as $err) {
                Flash::error($err);
            }
            $this->redirect(BASE_URL . '/reset-password/' . $token);
            return;
        }

        $user = Database::selectOne(
            "SELECT * FROM users WHERE reset_token = ? AND reset_token_expires_at > NOW() AND deleted_at IS NULL",
            [$token]
        );

        if (!$user) {
            Flash::error('Invalid or expired reset link.');
            $this->redirect(BASE_URL . '/forgot-password');
            return;
        }

        Database::update(
            "UPDATE users SET password = ?, reset_token = NULL, reset_token_expires_at = NULL, updated_at = NOW() WHERE id = ?",
            [hashPassword($password), $user['id']]
        );

        Audit::log('password_reset_completed', 'auth', $user['id']);
        Flash::success('Password reset successfully. Please log in with your new password.');
        $this->redirect(BASE_URL . '/login');
    }

    // ─── Lockout Helpers ──────────────────────────────────────────────────

    private function isLockedOut(string $email): bool
    {
        $key     = 'login_attempts_' . md5($email);
        $data    = Session::get($key, ['count' => 0, 'time' => 0]);
        $elapsed = time() - $data['time'];

        if ($data['count'] >= $this->maxAttempts && $elapsed < $this->lockoutDuration) {
            return true;
        }

        if ($elapsed >= $this->lockoutDuration) {
            Session::remove($key);
        }

        return false;
    }

    private function incrementFailedAttempts(string $email): void
    {
        $key  = 'login_attempts_' . md5($email);
        $data = Session::get($key, ['count' => 0, 'time' => time()]);
        $data['count']++;
        $data['time'] = time();
        Session::set($key, $data);
    }

    private function clearFailedAttempts(string $email): void
    {
        Session::remove('login_attempts_' . md5($email));
    }
}
