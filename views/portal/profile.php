<div class="d-flex align-items-center gap-2 mb-4">
    <h4 style="font-weight:800;color:var(--portal-text);margin:0;">
        <i class="bi bi-person-circle me-2" style="color:var(--portal-primary);"></i>My Profile
    </h4>
</div>

<div class="row g-3">

    <!-- Left: avatar + summary -->
    <div class="col-lg-4">
        <div class="portal-card text-center mb-3">
            <div class="portal-card-body">
                <div style="position:relative;display:inline-block;margin-bottom:1rem;">
                    <img id="avatar-preview"
                         src="<?= avatarUrl($account['photo'] ?? null, $account['name'] ?? 'P') ?>"
                         style="width:96px;height:96px;border-radius:50%;object-fit:cover;
                                border:3px solid var(--portal-primary);box-shadow:0 4px 16px rgba(14,165,233,.2);">
                    <label for="avatar-input" style="position:absolute;bottom:0;right:0;width:30px;height:30px;
                           background:var(--portal-primary);border-radius:50%;display:flex;
                           align-items:center;justify-content:center;cursor:pointer;
                           border:2px solid #fff;box-shadow:var(--portal-shadow-sm);">
                        <i class="bi bi-camera-fill" style="color:#fff;font-size:.75rem;"></i>
                    </label>
                </div>

                <form action="<?= BASE_URL ?>/portal/profile/avatar" method="POST"
                      enctype="multipart/form-data" id="avatar-form">
                    <?= csrfField() ?>
                    <input type="file" id="avatar-input" name="avatar" accept="image/*" class="d-none"
                           onchange="previewAndSubmit(this)">
                </form>

                <h5 style="font-weight:800;color:var(--portal-text);margin-bottom:.2rem;">
                    <?= e($account['name'] ?? '') ?>
                </h5>
                <div style="font-size:13px;color:var(--portal-primary);font-weight:600;">
                    <?= e($account['patient_code'] ?? '') ?>
                </div>
                <div style="font-size:12.5px;color:var(--portal-text-muted);margin-top:.25rem;">
                    <?= e($account['email'] ?? '') ?>
                </div>

                <div class="mt-3 d-flex justify-content-center gap-2 flex-wrap">
                    <?php if ($account['blood_group']): ?>
                    <span style="background:rgba(239,68,68,.1);color:#b91c1c;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:600;">
                        <i class="bi bi-droplet-fill me-1"></i><?= e($account['blood_group']) ?>
                    </span>
                    <?php endif; ?>
                    <span style="background:var(--portal-primary-light);color:var(--portal-primary);padding:3px 10px;border-radius:20px;font-size:12px;font-weight:600;text-transform:capitalize;">
                        <?= e($account['gender'] ?? '') ?>
                    </span>
                    <?php if ($account['date_of_birth']): ?>
                    <span style="background:rgba(16,185,129,.1);color:#047857;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:600;">
                        <?= calculateAge($account['date_of_birth']) ?> yrs
                    </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Medical info (read-only) -->
        <div class="portal-card">
            <div class="portal-card-header"><span><i class="bi bi-heart-pulse me-2" style="color:var(--portal-danger);"></i>Medical Info</span></div>
            <div class="portal-card-body" style="font-size:13px;">
                <?php if ($account['allergies']): ?>
                <div class="mb-2">
                    <div style="font-size:11px;text-transform:uppercase;font-weight:700;color:var(--portal-danger);letter-spacing:.05em;">Allergies</div>
                    <div style="color:var(--portal-danger);"><?= e($account['allergies']) ?></div>
                </div>
                <?php endif; ?>
                <?php if ($account['chronic_diseases']): ?>
                <div class="mb-2">
                    <div style="font-size:11px;text-transform:uppercase;font-weight:700;color:var(--portal-text-muted);letter-spacing:.05em;">Chronic Conditions</div>
                    <div><?= e($account['chronic_diseases']) ?></div>
                </div>
                <?php endif; ?>
                <?php if ($account['insurance_provider']): ?>
                <div class="mb-2">
                    <div style="font-size:11px;text-transform:uppercase;font-weight:700;color:var(--portal-text-muted);letter-spacing:.05em;">Insurance</div>
                    <div><?= e($account['insurance_provider']) ?> — <?= e($account['insurance_number'] ?? '—') ?></div>
                </div>
                <?php endif; ?>
                <?php if (!$account['allergies'] && !$account['chronic_diseases'] && !$account['insurance_provider']): ?>
                <span style="color:var(--portal-text-muted);">No medical info on record.</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right: editable info + password -->
    <div class="col-lg-8 d-flex flex-column gap-3">

        <!-- Personal / contact info -->
        <div class="portal-card">
            <div class="portal-card-header">
                <span><i class="bi bi-pencil-square me-2" style="color:var(--portal-primary);"></i>Personal Information</span>
            </div>
            <div class="portal-card-body">
                <form action="<?= BASE_URL ?>/portal/profile/update" method="POST" data-loading>
                    <?= csrfField() ?>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label">Full Name <span style="font-size:11px;color:var(--portal-text-muted);">(contact clinic to change)</span></label>
                            <input type="text" class="form-control" value="<?= e($account['name'] ?? '') ?>" disabled
                                   style="background:#f8fbff;cursor:not-allowed;">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Patient ID</label>
                            <input type="text" class="form-control" value="<?= e($account['patient_code'] ?? '') ?>" disabled
                                   style="background:#f8fbff;cursor:not-allowed;">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Phone <span style="color:var(--portal-danger);">*</span></label>
                            <input type="tel" name="phone" class="form-control"
                                   value="<?= e(old('phone', $account['phone'] ?? '')) ?>" required>
                            <?= validationError('phone') ?>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Alternative Phone</label>
                            <input type="tel" name="phone_alt" class="form-control"
                                   value="<?= e(old('phone_alt', $account['phone_alt'] ?? '')) ?>"
                                   placeholder="Optional">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <input type="text" name="address" class="form-control"
                                   value="<?= e(old('address', $account['address'] ?? '')) ?>" placeholder="Street address">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control"
                                   value="<?= e(old('city', $account['city'] ?? '')) ?>">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Province</label>
                            <input type="text" name="province" class="form-control"
                                   value="<?= e(old('province', $account['province'] ?? '')) ?>">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Occupation</label>
                            <input type="text" name="occupation" class="form-control"
                                   value="<?= e(old('occupation', $account['occupation'] ?? '')) ?>">
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn-portal">
                            <i class="bi bi-check2"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Change password -->
        <div class="portal-card" id="change-password">
            <div class="portal-card-header">
                <span><i class="bi bi-shield-lock me-2" style="color:var(--portal-primary);"></i>Change Password</span>
            </div>
            <div class="portal-card-body">
                <form action="<?= BASE_URL ?>/portal/profile/password" method="POST" data-loading>
                    <?= csrfField() ?>
                    <div class="row g-3">
                        <div class="col-sm-4">
                            <label class="form-label">Current Password</label>
                            <input type="password" name="current_password" class="form-control" required autocomplete="current-password">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" required autocomplete="new-password"
                                   placeholder="Min 8, mixed case, number, symbol">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="new_password_confirmation" class="form-control" required autocomplete="new-password">
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn-portal">
                            <i class="bi bi-key"></i> Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Emergency contact (read-only) -->
        <?php if ($account['emergency_contact_name']): ?>
        <div class="portal-card">
            <div class="portal-card-header"><span><i class="bi bi-telephone-fill me-2" style="color:var(--portal-warning);"></i>Emergency Contact</span></div>
            <div class="portal-card-body" style="font-size:13.5px;">
                <div class="row g-2">
                    <div class="col-sm-4">
                        <div style="font-size:11px;text-transform:uppercase;font-weight:700;color:var(--portal-text-muted);letter-spacing:.05em;">Name</div>
                        <div><?= e($account['emergency_contact_name']) ?></div>
                    </div>
                    <div class="col-sm-4">
                        <div style="font-size:11px;text-transform:uppercase;font-weight:700;color:var(--portal-text-muted);letter-spacing:.05em;">Phone</div>
                        <div><?= e($account['emergency_contact_phone'] ?? '—') ?></div>
                    </div>
                    <div class="col-sm-4">
                        <div style="font-size:11px;text-transform:uppercase;font-weight:700;color:var(--portal-text-muted);letter-spacing:.05em;">Relation</div>
                        <div><?= e($account['emergency_contact_relation'] ?? '—') ?></div>
                    </div>
                </div>
                <p style="font-size:11.5px;color:var(--portal-text-muted);margin-top:.75rem;margin-bottom:0;">
                    <i class="bi bi-info-circle me-1"></i>To update emergency contact details, please visit the clinic reception.
                </p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function previewAndSubmit(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('avatar-preview').src = e.target.result;
        document.getElementById('avatar-form').submit();
    };
    reader.readAsDataURL(input.files[0]);
}
</script>
