<div class="auth-card mx-auto">
    <div class="card">
        <div class="card-body">

            <div class="text-center mb-4">
                <i class="bi bi-shield-lock-fill text-success" style="font-size:2.5rem;"></i>
                <h4 class="auth-title mt-2">Reset Password</h4>
                <p class="auth-subtitle">Choose a strong new password for your account.</p>
            </div>

            <form action="<?= url('reset-password') ?>" method="POST" id="reset-form" novalidate>
                <?= csrfField() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">

                <!-- New Password -->
                <div class="mb-3">
                    <label for="password" class="form-label">New Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                        <input type="password"
                               id="password"
                               name="password"
                               class="form-control"
                               placeholder="••••••••"
                               minlength="8"
                               required>
                        <button type="button" class="btn btn-light border" onclick="togglePw('password','eye1')">
                            <i class="bi bi-eye" id="eye1"></i>
                        </button>
                    </div>
                    <small class="text-muted">Min. 8 characters, uppercase, lowercase, number, special character.</small>
                </div>

                <!-- Confirm Password -->
                <div class="mb-4">
                    <label for="password_confirmation" class="form-label">Confirm New Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-lock-fill text-muted"></i></span>
                        <input type="password"
                               id="password_confirmation"
                               name="password_confirmation"
                               class="form-control"
                               placeholder="••••••••"
                               required>
                        <button type="button" class="btn btn-light border" onclick="togglePw('password_confirmation','eye2')">
                            <i class="bi bi-eye" id="eye2"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-success w-100 py-2">
                    <i class="bi bi-check-circle me-2"></i>Reset Password
                </button>
            </form>

            <div class="text-center mt-3">
                <a href="<?= url('login') ?>" class="text-muted text-decoration-none" style="font-size:13px;">
                    <i class="bi bi-arrow-left me-1"></i>Back to Login
                </a>
            </div>

        </div>
    </div>
</div>

<script>
function togglePw(inputId, iconId) {
    const pw  = document.getElementById(inputId);
    const ico = document.getElementById(iconId);
    if (pw.type === 'password') {
        pw.type = 'text';
        ico.className = 'bi bi-eye-slash';
    } else {
        pw.type = 'password';
        ico.className = 'bi bi-eye';
    }
}
</script>
