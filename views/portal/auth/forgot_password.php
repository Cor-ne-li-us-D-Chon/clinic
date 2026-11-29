<div>
    <div class="text-center mb-4">
        <div style="width:48px;height:48px;background:rgba(14,165,233,0.12);border-radius:14px;display:flex;align-items:center;justify-content:center;margin:0 auto 0.75rem;">
            <i class="bi bi-key" style="font-size:1.3rem;color:#38bdf8;"></i>
        </div>
        <h1 style="font-size:1.35rem;font-weight:800;color:#f1f5f9;letter-spacing:-0.02em;">Forgot Password?</h1>
        <p style="font-size:12.5px;color:rgba(148,163,184,0.8);margin:0;">
            Enter your portal email and we'll send a reset link.
        </p>
    </div>

    <form action="<?= BASE_URL ?>/portal/forgot-password" method="POST" data-loading>
        <?= csrfField() ?>
        <div class="mb-4">
            <label class="form-label" style="color:#94a3b8;">Email address</label>
            <div class="input-group">
                <span class="input-group-text" style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#64748b;">
                    <i class="bi bi-envelope"></i>
                </span>
                <input type="email" name="email"
                       class="form-control" placeholder="your@email.com"
                       autocomplete="email" required
                       style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#f1f5f9;border-left:none;">
            </div>
        </div>

        <button type="submit"
                style="width:100%;padding:.7rem;font-size:14px;font-weight:700;border-radius:10px;
                       background:linear-gradient(135deg,#0ea5e9,#2563eb);border:none;color:#fff;
                       box-shadow:0 4px 16px rgba(14,165,233,.35);cursor:pointer;">
            <i class="bi bi-send me-1"></i> Send Reset Link
        </button>
    </form>

    <div class="text-center mt-4">
        <a href="<?= BASE_URL ?>/portal/login"
           style="font-size:13px;color:#38bdf8;text-decoration:none;">
            <i class="bi bi-arrow-left me-1"></i> Back to Sign In
        </a>
    </div>
</div>
