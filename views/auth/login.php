<div class="auth-card mx-auto">
    <div class="card">
        <div class="card-body">

            <!-- Header -->
            <div class="auth-header">
                <div class="auth-header-icon">
                    <i class="bi bi-hospital-fill"></i>
                </div>
                <h1 class="auth-title">Welcome back</h1>
                <p class="auth-subtitle">Sign in to your clinic account to continue</p>
            </div>

            <form action="<?= url('login') ?>" method="POST" id="login-form" novalidate>
                <?= csrfField() ?>

                <!-- Email -->
                <div class="mb-3">
                    <label for="email" class="form-label">Email address</label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-envelope"></i>
                        </span>
                        <input type="email"
                               id="email"
                               name="email"
                               class="form-control <?= hasError('email') ?>"
                               placeholder="you@clinic.rw"
                               value="<?= e(old('email')) ?>"
                               autocomplete="email"
                               required>
                    </div>
                    <?= validationError('email') ?>
                </div>

                <!-- Password -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="password" class="form-label mb-0">Password</label>
                        <a href="<?= url('forgot-password') ?>" class="auth-forgot-link">
                            Forgot password?
                        </a>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-lock"></i>
                        </span>
                        <input type="password"
                               id="password"
                               name="password"
                               class="form-control <?= hasError('password') ?>"
                               placeholder="••••••••"
                               autocomplete="current-password"
                               required>
                        <button type="button" class="btn" id="toggle-password" tabindex="-1" aria-label="Show password">
                            <i class="bi bi-eye" id="eye-icon"></i>
                        </button>
                    </div>
                    <?= validationError('password') ?>
                </div>

                <!-- Remember me -->
                <div class="mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                        <label class="form-check-label" for="remember">Keep me signed in</label>
                    </div>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn btn-primary" id="login-btn">
                    <i class="bi bi-box-arrow-in-right me-1"></i>
                    Sign In
                </button>

            </form>

            <!-- Patient Portal link -->
            <div class="auth-divider">
                <span>are you a patient?</span>
            </div>

            <a href="<?= BASE_URL ?>/portal/login"
               class="d-flex align-items-center justify-content-center gap-2 w-100 py-2 px-3 text-decoration-none"
               style="background:linear-gradient(135deg,rgba(14,165,233,0.08),rgba(37,99,235,0.08));
                      border:1.5px solid rgba(14,165,233,0.3);border-radius:10px;
                      color:#0284c7;font-weight:600;font-size:13.5px;
                      transition:all .2s;"
               onmouseover="this.style.background='linear-gradient(135deg,rgba(14,165,233,0.15),rgba(37,99,235,0.15))';this.style.borderColor='#0ea5e9';"
               onmouseout="this.style.background='linear-gradient(135deg,rgba(14,165,233,0.08),rgba(37,99,235,0.08))';this.style.borderColor='rgba(14,165,233,0.3)';">
                <i class="bi bi-person-heart" style="font-size:1.1rem;"></i>
                Access Patient Portal
            </a>

            <div style="text-align:center;margin-top:.65rem;font-size:12px;color:#9ca3af;">
                New patient?
                <a href="<?= BASE_URL ?>/portal/register"
                   style="color:#0ea5e9;font-weight:600;text-decoration:none;">
                    Create a portal account
                </a>
            </div>

            <!-- Demo credentials -->
            <div class="auth-divider">
                <span>staff credentials</span>
            </div>

            <div class="auth-demo-box">
                <p>Admin account</p>
                <code>admin@clinic.rw</code>
                &nbsp;/&nbsp;
                <code>Admin@123!</code>
            </div>

        </div>
    </div>
</div>

<script>
// Toggle password visibility
document.getElementById('toggle-password').addEventListener('click', function () {
    const pw  = document.getElementById('password');
    const ico = document.getElementById('eye-icon');
    if (pw.type === 'password') {
        pw.type = 'text';
        ico.className = 'bi bi-eye-slash';
    } else {
        pw.type = 'password';
        ico.className = 'bi bi-eye';
    }
});

// Loading state on submit
document.getElementById('login-form').addEventListener('submit', function () {
    const btn = document.getElementById('login-btn');
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Signing in…';
    btn.disabled = true;
});
</script>
