<div>
    <div class="text-center mb-4">
        <div style="width:48px;height:48px;background:rgba(14,165,233,0.12);border-radius:14px;display:flex;align-items:center;justify-content:center;margin:0 auto .75rem;">
            <i class="bi bi-shield-lock" style="font-size:1.3rem;color:#38bdf8;"></i>
        </div>
        <h1 style="font-size:1.35rem;font-weight:800;color:#f1f5f9;letter-spacing:-0.02em;">Set New Password</h1>
        <p style="font-size:12.5px;color:rgba(148,163,184,0.8);margin:0;">
            Choose a strong password for your portal account.
        </p>
    </div>

    <form action="<?= BASE_URL ?>/portal/reset-password" method="POST" data-loading>
        <?= csrfField() ?>
        <input type="hidden" name="token" value="<?= e($token ?? '') ?>">

        <div class="mb-3">
            <label class="form-label" style="color:#94a3b8;">New Password</label>
            <div class="input-group">
                <span class="input-group-text" style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#64748b;">
                    <i class="bi bi-lock"></i>
                </span>
                <input type="password" id="rp-pw" name="password"
                       class="form-control <?= hasError('password') ?>"
                       placeholder="Min. 8 chars — uppercase, number, symbol"
                       autocomplete="new-password" required
                       style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#f1f5f9;border-left:none;border-right:none;">
                <button type="button" data-toggle-pw="rp-pw"
                        style="background:rgba(255,255,255,0.05);border:1.5px solid rgba(255,255,255,0.1);border-left:none;border-radius:0 8px 8px 0;color:#64748b;padding:0 .85rem;cursor:pointer;">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
            <?= validationError('password') ?>
        </div>

        <div class="mb-4">
            <label class="form-label" style="color:#94a3b8;">Confirm New Password</label>
            <div class="input-group">
                <span class="input-group-text" style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#64748b;">
                    <i class="bi bi-lock-fill"></i>
                </span>
                <input type="password" id="rp-pw2" name="password_confirmation"
                       class="form-control"
                       placeholder="Repeat password"
                       autocomplete="new-password" required
                       style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#f1f5f9;border-left:none;border-right:none;">
                <button type="button" data-toggle-pw="rp-pw2"
                        style="background:rgba(255,255,255,0.05);border:1.5px solid rgba(255,255,255,0.1);border-left:none;border-radius:0 8px 8px 0;color:#64748b;padding:0 .85rem;cursor:pointer;">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <button type="submit"
                style="width:100%;padding:.7rem;font-size:14px;font-weight:700;border-radius:10px;
                       background:linear-gradient(135deg,#0ea5e9,#2563eb);border:none;color:#fff;
                       box-shadow:0 4px 16px rgba(14,165,233,.35);cursor:pointer;">
            <i class="bi bi-check-circle me-1"></i> Update Password
        </button>
    </form>
</div>
<script>
document.querySelectorAll('[data-toggle-pw]').forEach(btn => {
    btn.addEventListener('click', function() {
        const inp = document.getElementById(this.dataset.togglePw);
        const ico = this.querySelector('i');
        if (!inp) return;
        inp.type = inp.type === 'password' ? 'text' : 'password';
        ico && (ico.className = inp.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash');
    });
});
</script>
