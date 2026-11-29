<div>
    <div class="text-center mb-4">
        <h1 style="font-size:1.45rem;font-weight:800;color:#f1f5f9;letter-spacing:-0.02em;">Welcome back</h1>
        <p style="font-size:13px;color:rgba(148,163,184,0.8);margin:0;">Sign in to your patient portal</p>
    </div>

    <form action="<?= BASE_URL ?>/portal/login" method="POST" data-loading>
        <?= csrfField() ?>

        <div class="mb-3">
            <label class="form-label" style="color:#94a3b8;">Email address</label>
            <div class="input-group">
                <span class="input-group-text" style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#64748b;">
                    <i class="bi bi-envelope"></i>
                </span>
                <input type="email" name="email" class="form-control <?= hasError('email') ?>"
                       value="<?= e(old('email')) ?>" placeholder="you@example.com"
                       autocomplete="email" required
                       style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#f1f5f9;border-left:none;">
            </div>
            <?= validationError('email') ?>
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label mb-0" style="color:#94a3b8;">Password</label>
                <a href="<?= BASE_URL ?>/portal/forgot-password"
                   style="font-size:12px;font-weight:600;color:#38bdf8;text-decoration:none;">
                    Forgot password?
                </a>
            </div>
            <div class="input-group">
                <span class="input-group-text" style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#64748b;">
                    <i class="bi bi-lock"></i>
                </span>
                <input type="password" id="login-pw" name="password"
                       class="form-control <?= hasError('password') ?>"
                       placeholder="••••••••" autocomplete="current-password" required
                       style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#f1f5f9;border-left:none;border-right:none;">
                <button type="button" data-toggle-pw="login-pw"
                        style="background:rgba(255,255,255,0.05);border:1.5px solid rgba(255,255,255,0.1);border-left:none;border-radius:0 8px 8px 0;color:#64748b;padding:0 0.85rem;cursor:pointer;transition:color .15s;">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
            <?= validationError('password') ?>
        </div>

        <div class="mb-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1"
                       style="background-color:rgba(255,255,255,0.08);border-color:rgba(255,255,255,0.2);">
                <label class="form-check-label" for="remember" style="font-size:13px;color:#64748b;cursor:pointer;">
                    Keep me signed in for 30 days
                </label>
            </div>
        </div>

        <button type="submit"
                style="width:100%;padding:.7rem 1rem;font-size:14px;font-weight:700;border-radius:10px;
                       background:linear-gradient(135deg,#0ea5e9,#2563eb);border:none;color:#fff;
                       box-shadow:0 4px 16px rgba(14,165,233,.35);transition:all .2s;cursor:pointer;"
                onmouseover="this.style.transform='translateY(-1px)';this.style.boxShadow='0 6px 22px rgba(14,165,233,.45)'"
                onmouseout="this.style.transform='';this.style.boxShadow='0 4px 16px rgba(14,165,233,.35)'">
            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
        </button>
    </form>

    <div style="display:flex;align-items:center;gap:.75rem;margin:1.25rem 0;">
        <div style="flex:1;height:1px;background:rgba(255,255,255,0.08);"></div>
        <span style="font-size:11.5px;color:#475569;">don't have an account?</span>
        <div style="flex:1;height:1px;background:rgba(255,255,255,0.08);"></div>
    </div>

    <a href="<?= BASE_URL ?>/portal/register"
       style="display:block;text-align:center;padding:.6rem;border:1.5px solid rgba(14,165,233,.35);
              border-radius:10px;font-size:13px;font-weight:600;color:#38bdf8;text-decoration:none;
              transition:all .2s;"
       onmouseover="this.style.background='rgba(14,165,233,.08)'"
       onmouseout="this.style.background='transparent'">
        <i class="bi bi-person-plus me-1"></i> Create Portal Account
    </a>
</div>

<script>
// Password toggle for the auth page (portal.js may not be loaded on auth layout)
document.querySelectorAll('[data-toggle-pw]').forEach(btn => {
    btn.addEventListener('click', function() {
        const inp = document.getElementById(this.dataset.togglePw);
        const ico = this.querySelector('i');
        if (!inp) return;
        inp.type = inp.type === 'password' ? 'text' : 'password';
        ico && (ico.className = inp.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash');
    });
});
document.querySelectorAll('form[data-loading]').forEach(f => {
    f.addEventListener('submit', function() {
        const btn = this.querySelector('[type="submit"]');
        if (!btn || btn.disabled) return;
        btn.textContent = 'Signing in…'; btn.disabled = true;
    });
});
</script>
