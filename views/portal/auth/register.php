<div>
    <div class="text-center mb-4">
        <h1 style="font-size:1.4rem;font-weight:800;color:#f1f5f9;letter-spacing:-0.02em;">Create Your Account</h1>
        <p style="font-size:12.5px;color:rgba(148,163,184,0.8);margin:0;">
            Use your Patient ID from your clinic registration card
        </p>
    </div>

    <form action="<?= BASE_URL ?>/portal/register" method="POST" data-loading>
        <?= csrfField() ?>

        <div class="mb-3">
            <label class="form-label" style="color:#94a3b8;">Patient ID <span style="color:#ef4444;">*</span></label>
            <div class="input-group">
                <span class="input-group-text" style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#64748b;">
                    <i class="bi bi-credit-card"></i>
                </span>
                <input type="text" name="patient_code"
                       class="form-control <?= hasError('patient_code') ?>"
                       value="<?= e(old('patient_code')) ?>"
                       placeholder="e.g. PAT-20240101-0001"
                       autocomplete="off" required
                       style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#f1f5f9;border-left:none;text-transform:uppercase;">
            </div>
            <?= validationError('patient_code') ?>
            <div style="font-size:11px;color:#475569;margin-top:4px;">
                <i class="bi bi-info-circle me-1"></i>Find your Patient ID on your clinic registration card or ask at reception.
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label" style="color:#94a3b8;">Email address <span style="color:#ef4444;">*</span></label>
            <div class="input-group">
                <span class="input-group-text" style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#64748b;">
                    <i class="bi bi-envelope"></i>
                </span>
                <input type="email" name="email"
                       class="form-control <?= hasError('email') ?>"
                       value="<?= e(old('email')) ?>"
                       placeholder="your@email.com" autocomplete="email" required
                       style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#f1f5f9;border-left:none;">
            </div>
            <?= validationError('email') ?>
        </div>

        <div class="mb-3">
            <label class="form-label" style="color:#94a3b8;">Password <span style="color:#ef4444;">*</span></label>
            <div class="input-group">
                <span class="input-group-text" style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#64748b;">
                    <i class="bi bi-lock"></i>
                </span>
                <input type="password" id="reg-pw" name="password"
                       class="form-control <?= hasError('password') ?>"
                       placeholder="Min. 8 chars, mixed case, number & symbol"
                       autocomplete="new-password" required
                       style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#f1f5f9;border-left:none;border-right:none;">
                <button type="button" data-toggle-pw="reg-pw"
                        style="background:rgba(255,255,255,0.05);border:1.5px solid rgba(255,255,255,0.1);border-left:none;border-radius:0 8px 8px 0;color:#64748b;padding:0 .85rem;cursor:pointer;">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
            <?= validationError('password') ?>
        </div>

        <div class="mb-4">
            <label class="form-label" style="color:#94a3b8;">Confirm Password <span style="color:#ef4444;">*</span></label>
            <div class="input-group">
                <span class="input-group-text" style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#64748b;">
                    <i class="bi bi-lock-fill"></i>
                </span>
                <input type="password" id="reg-pw2" name="password_confirmation"
                       class="form-control <?= hasError('password_confirmation') ?>"
                       placeholder="Repeat password"
                       autocomplete="new-password" required
                       style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#f1f5f9;border-left:none;border-right:none;">
                <button type="button" data-toggle-pw="reg-pw2"
                        style="background:rgba(255,255,255,0.05);border:1.5px solid rgba(255,255,255,0.1);border-left:none;border-radius:0 8px 8px 0;color:#64748b;padding:0 .85rem;cursor:pointer;">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
            <?= validationError('password_confirmation') ?>
        </div>

        <!-- Info box -->
        <div style="background:rgba(14,165,233,0.08);border-left:3px solid #0ea5e9;border-radius:8px;padding:.7rem .9rem;font-size:12px;color:#7dd3fc;margin-bottom:1.25rem;">
            <i class="bi bi-info-circle me-1"></i>
            Your account will be <strong>reviewed by clinic staff</strong> before activation. You'll be notified once approved.
        </div>

        <button type="submit"
                style="width:100%;padding:.7rem 1rem;font-size:14px;font-weight:700;border-radius:10px;
                       background:linear-gradient(135deg,#0ea5e9,#2563eb);border:none;color:#fff;
                       box-shadow:0 4px 16px rgba(14,165,233,.35);cursor:pointer;">
            <i class="bi bi-person-check me-1"></i> Create Account
        </button>
    </form>

    <div style="display:flex;align-items:center;gap:.75rem;margin:1.25rem 0;">
        <div style="flex:1;height:1px;background:rgba(255,255,255,0.08);"></div>
        <span style="font-size:11.5px;color:#475569;">already registered?</span>
        <div style="flex:1;height:1px;background:rgba(255,255,255,0.08);"></div>
    </div>

    <a href="<?= BASE_URL ?>/portal/login"
       style="display:block;text-align:center;padding:.6rem;border:1.5px solid rgba(14,165,233,.35);
              border-radius:10px;font-size:13px;font-weight:600;color:#38bdf8;text-decoration:none;">
        <i class="bi bi-box-arrow-in-right me-1"></i> Back to Sign In
    </a>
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
// Uppercase patient code
document.querySelector('[name="patient_code"]')?.addEventListener('input', function() {
    const pos = this.selectionStart;
    this.value = this.value.toUpperCase();
    this.setSelectionRange(pos, pos);
});
</script>
