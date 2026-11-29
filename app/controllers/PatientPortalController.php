<?php
/**
 * Patient Portal Controller
 * Handles patient-facing authentication: register, login, logout,
 * forgot-password, reset-password.
 */
class PatientPortalController extends BaseController
{
    private PatientAccountModel $accountModel;
    private PatientModel        $patientModel;

    public function __construct()
    {
        parent::__construct();
        $this->accountModel = new PatientAccountModel();
        $this->patientModel = new PatientModel();
    }

    // ─── Helper: current portal patient from session ───────────────────────

    private function portalPatient(): ?array
    {
        return Session::get('portal_patient');
    }

    // ─── Register ─────────────────────────────────────────────────────────

    public function showRegister(): void
    {
        $this->view('portal.auth.register', [
            'pageTitle' => 'Patient Portal — Create Account',
        ], 'portal_auth');
    }

    public function register(): void
    {
        Csrf::validate();

        $data = $this->validate([
            'patient_code'          => 'required',
            'email'                 => 'required|email',
            'password'              => 'required|min_length:8|strong_password|confirmed',
            'password_confirmation' => 'required',
        ], [
            'patient_code.required' => 'Your Patient ID is required (e.g. PAT-20240101-0001).',
            'email.required'        => 'Email address is required.',
            'email.email'           => 'Please enter a valid email address.',
            'password.strong_password' =>
                'Password must be at least 8 characters and contain uppercase, lowercase, a number, and a special character.',
        ]);

        // Find the patient record
        $patient = Database::selectOne(
            "SELECT * FROM patients WHERE patient_id = ? AND deleted_at IS NULL",
            [strtoupper(trim($data['patient_code']))]
        );

        if (!$patient) {
            Flash::error('Patient ID not found. Please check your ID card or contact the clinic.');
            Session::flashInput(['patient_code' => $data['patient_code'], 'email' => $data['email']]);
            $this->redirect(BASE_URL . '/portal/register');
            return;
        }

        // Prevent duplicate portal account per patient
        if ($this->accountModel->findByPatientId($patient['id'])) {
            Flash::error('A portal account already exists for this Patient ID. Please log in instead.');
            $this->redirect(BASE_URL . '/portal/login');
            return;
        }

        // Email must not be taken by another account
        if ($this->accountModel->emailExists($data['email'])) {
            Flash::error('This email is already registered. Please use a different email or log in.');
            Session::flashInput(['patient_code' => $data['patient_code']]);
            $this->redirect(BASE_URL . '/portal/register');
            return;
        }

        // Create the account — status = pending (requires admin approval)
        $accountId = $this->accountModel->create([
            'patient_id' => $patient['id'],
            'email'      => $data['email'],
            'password'   => hashPassword($data['password']),
            'status'     => 'pending',
        ]);

        // Notify admins (insert into main notifications for all admin users)
        $admins = Database::select(
            "SELECT u.id FROM users u JOIN roles r ON u.role_id = r.id
             WHERE r.slug = 'admin' AND u.status = 'active' AND u.deleted_at IS NULL"
        );
        foreach ($admins as $admin) {
            Database::insert(
                "INSERT INTO notifications (user_id, type, title, message, icon, link, created_at)
                 VALUES (?, 'portal_registration', ?, ?, 'person-plus', ?, NOW())",
                [
                    $admin['id'],
                    'New Portal Registration',
                    $patient['name'] . ' has requested a patient portal account.',
                    BASE_URL . '/admin/portal-accounts',
                ]
            );
        }

        Audit::log('portal_registered', 'patient_accounts', $accountId, [
            'patient_id' => $patient['id'],
            'email'      => $data['email'],
        ]);

        Flash::success('Account created! Your account is pending approval. You will be able to log in once an administrator activates it.');
        $this->redirect(BASE_URL . '/portal/login');
    }

    // ─── Login ─────────────────────────────────────────────────────────────

    public function showLogin(): void
    {
        $this->view('portal.auth.login', [
            'pageTitle' => 'Patient Portal — Sign In',
        ], 'portal_auth');
    }

    public function login(): void
    {
        Csrf::validate();

        $email    = trim($this->post('email', ''));
        $password = $this->post('password', '');
        $remember = (bool) $this->post('remember', false);

        if (empty($email) || empty($password)) {
            Flash::error('Email and password are required.');
            Session::flashInput(['email' => $email]);
            $this->redirect(BASE_URL . '/portal/login');
            return;
        }

        $account = $this->accountModel->findByEmail($email);

        if (!$account) {
            Flash::error('No portal account found with that email address.');
            Session::flashInput(['email' => $email]);
            $this->redirect(BASE_URL . '/portal/login');
            return;
        }

        // Lockout check
        if ($this->accountModel->isLockedOut($account)) {
            Flash::error('Too many failed attempts. Your account is temporarily locked. Please try again in 15 minutes.');
            $this->redirect(BASE_URL . '/portal/login');
            return;
        }

        // Status check before password verify
        if ($account['status'] === 'pending') {
            Flash::warning('Your portal account is awaiting admin approval. Please check back shortly.');
            $this->redirect(BASE_URL . '/portal/login');
            return;
        }

        if ($account['status'] === 'suspended') {
            Flash::error('Your portal account has been suspended. Please contact the clinic.');
            $this->redirect(BASE_URL . '/portal/login');
            return;
        }

        if (!verifyPassword($password, $account['password'])) {
            $this->accountModel->incrementLoginAttempts($account['id']);
            Flash::error('Incorrect password. Please try again.');
            Session::flashInput(['email' => $email]);
            $this->redirect(BASE_URL . '/portal/login');
            return;
        }

        // Successful login
        Session::regenerate();
        Session::set('portal_account_id', $account['id']);
        Session::set('portal_patient', $account);

        $this->accountModel->recordLogin($account['id'], $_SERVER['REMOTE_ADDR'] ?? '');

        if ($remember) {
            $token = generateToken(64);
            $this->accountModel->setRememberToken($account['id'], $token);
            setcookie('portal_remember', $token, time() + (30 * 86400), '/', '', false, true);
        }

        Audit::log('portal_login', 'patient_accounts', $account['id'], ['email' => $email]);

        $intended = Session::getFlash('_redirect_after_login') ?? BASE_URL . '/portal/dashboard';
        Flash::success('Welcome back, ' . $account['name'] . '!');
        $this->redirect($intended);
    }

    // ─── Logout ────────────────────────────────────────────────────────────

    public function logout(): void
    {
        Csrf::validate();

        $accountId = Session::get('portal_account_id');
        if ($accountId) {
            $this->accountModel->clearRememberToken((int)$accountId);
            Audit::log('portal_logout', 'patient_accounts', (int)$accountId);
        }

        Session::remove('portal_account_id');
        Session::remove('portal_patient');

        // Clear remember cookie
        if (isset($_COOKIE['portal_remember'])) {
            setcookie('portal_remember', '', time() - 3600, '/', '', false, true);
        }

        Flash::success('You have been signed out of the patient portal.');
        $this->redirect(BASE_URL . '/portal/login');
    }

    // ─── Forgot Password ───────────────────────────────────────────────────

    public function showForgotPassword(): void
    {
        $this->view('portal.auth.forgot_password', [
            'pageTitle' => 'Patient Portal — Forgot Password',
        ], 'portal_auth');
    }

    public function forgotPassword(): void
    {
        Csrf::validate();

        $email = trim($this->post('email', ''));

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flash::error('Please enter a valid email address.');
            $this->redirect(BASE_URL . '/portal/forgot-password');
            return;
        }

        $account = $this->accountModel->findByEmail($email);

        // Always show success to prevent email enumeration
        if ($account && $account['status'] === 'active') {
            $token = generateToken(64);
            $this->accountModel->setResetToken($account['id'], $token);

            // Send reset email (uses existing Mailer; graceful failure if mail unavailable)
            try {
                $resetLink = BASE_URL . '/portal/reset-password/' . $token;
                $body = "Hi {$account['name']},\n\nClick the link below to reset your portal password:\n{$resetLink}\n\nThis link expires in 1 hour.\n\nIf you did not request this, please ignore this email.";
                Mailer::send($account['email'], 'Patient Portal — Reset Your Password', $body, false);
            } catch (Throwable $e) {
                Logger::warning('Portal password reset email failed: ' . $e->getMessage());
            }

            Audit::log('portal_password_reset_requested', 'patient_accounts', $account['id']);
        }

        Flash::success('If that email has a portal account, a reset link has been sent. Please check your inbox.');
        $this->redirect(BASE_URL . '/portal/forgot-password');
    }

    // ─── Reset Password ────────────────────────────────────────────────────

    public function showResetPassword(string $token): void
    {
        $account = $this->accountModel->findByResetToken($token);

        if (!$account) {
            Flash::error('This reset link is invalid or has expired. Please request a new one.');
            $this->redirect(BASE_URL . '/portal/forgot-password');
            return;
        }

        $this->view('portal.auth.reset_password', [
            'pageTitle' => 'Patient Portal — Reset Password',
            'token'     => $token,
        ], 'portal_auth');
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
            foreach ($v->errors() as $err) { Flash::error($err); }
            $this->redirect(BASE_URL . '/portal/reset-password/' . $token);
            return;
        }

        $account = $this->accountModel->findByResetToken($token);

        if (!$account) {
            Flash::error('This reset link is invalid or has expired.');
            $this->redirect(BASE_URL . '/portal/forgot-password');
            return;
        }

        $this->accountModel->updatePassword($account['id'], hashPassword($password));
        Audit::log('portal_password_reset', 'patient_accounts', $account['id']);

        Flash::success('Password updated successfully. Please log in with your new password.');
        $this->redirect(BASE_URL . '/portal/login');
    }
}
