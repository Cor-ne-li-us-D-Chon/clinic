<div class="auth-card mx-auto">
    <div class="card">
        <div class="card-body">

            <div class="text-center mb-4">
                <i class="bi bi-key-fill text-warning" style="font-size:2.5rem;"></i>
                <h4 class="auth-title mt-2">Forgot Password?</h4>
                <p class="auth-subtitle">Enter your email and we'll send you a reset link.</p>
            </div>

            <form action="<?= url('forgot-password') ?>" method="POST" novalidate>
                <?= csrfField() ?>

                <div class="mb-4">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                        <input type="email"
                               id="email"
                               name="email"
                               class="form-control"
                               placeholder="you@clinic.rw"
                               value="<?= e(old('email')) ?>"
                               required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="bi bi-send me-2"></i>Send Reset Link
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
