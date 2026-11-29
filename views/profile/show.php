<?php /** @var array $profileUser */ /** @var array $recentActivity */ ?>
<div class="page-header">
    <h4><i class="bi bi-person-circle me-2 text-primary"></i>My Profile</h4>
</div>

<div class="row g-4">

    <!-- ─── Left Column: Avatar + Info ─────────────────────────────────── -->
    <div class="col-lg-4">

        <!-- Avatar Card -->
        <div class="card text-center mb-4">
            <div class="card-body py-4">
                <div class="position-relative d-inline-block mb-3">
                    <img id="avatar-preview"
                         src="<?= avatarUrl($profileUser['photo'] ?? null, $profileUser['name'] ?? 'U') ?>"
                         alt="Avatar"
                         class="rounded-circle border"
                         style="width:110px;height:110px;object-fit:cover;">
                    <label for="avatar-input"
                           class="position-absolute bottom-0 end-0 btn btn-sm btn-primary rounded-circle p-1"
                           style="width:28px;height:28px;cursor:pointer;" title="Change Photo">
                        <i class="bi bi-camera" style="font-size:12px;"></i>
                    </label>
                </div>
                <h5 class="mb-0 fw-bold"><?= e($profileUser['name']) ?></h5>
                <p class="text-muted mb-1"><?= e($profileUser['email']) ?></p>
                <span class="badge bg-primary"><?= e(ucfirst($profileUser['role_name'] ?? $profileUser['role_slug'] ?? '')) ?></span>

                <!-- Hidden avatar upload form -->
                <form action="<?= url('profile/avatar') ?>" method="POST" id="avatar-form" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <input type="file" id="avatar-input" name="avatar" class="d-none"
                           accept=".jpg,.jpeg,.png,.webp" data-preview="avatar-preview">
                </form>
            </div>
        </div>

        <!-- Quick Info -->
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>Account Info</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <tr>
                        <td class="text-muted fw-semibold" style="width:40%">Phone</td>
                        <td><?= e($profileUser['phone'] ?? '—') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-semibold">Gender</td>
                        <td><?= e(ucfirst($profileUser['gender'] ?? '—')) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-semibold">Status</td>
                        <td><?= statusBadge($profileUser['status']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-semibold">Last Login</td>
                        <td><?= $profileUser['last_login_at'] ? formatDateTime($profileUser['last_login_at']) : '—' ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-semibold">Member Since</td>
                        <td><?= formatDate($profileUser['created_at']) ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="card">
            <div class="card-header"><i class="bi bi-clock-history me-2"></i>Recent Activity</div>
            <div class="card-body p-0">
                <?php if (empty($recentActivity)): ?>
                <p class="text-muted text-center py-3 mb-0">No activity yet.</p>
                <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach (array_slice($recentActivity, 0, 8) as $log): ?>
                    <li class="list-group-item px-3 py-2">
                        <div class="d-flex gap-2 align-items-start">
                            <i class="bi bi-circle-fill text-primary mt-1" style="font-size:6px;"></i>
                            <div>
                                <span class="fw-semibold text-capitalize"><?= e($log['action']) ?></span>
                                <span class="text-muted">on <?= e($log['module']) ?></span>
                                <div class="text-muted" style="font-size:11px;"><?= timeAgo($log['created_at']) ?></div>
                            </div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- ─── Right Column: Edit Forms ────────────────────────────────────── -->
    <div class="col-lg-8">

        <!-- Edit Profile -->
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-pencil me-2"></i>Edit Profile</div>
            <div class="card-body">
                <form action="<?= url('profile/update') ?>" method="POST" novalidate>
                    <?= csrfField() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control <?= hasError('name') ?>"
                                   value="<?= e(old('name') ?: $profileUser['name']) ?>" required>
                            <?= validationError('name') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control <?= hasError('email') ?>"
                                   value="<?= e(old('email') ?: $profileUser['email']) ?>" required>
                            <?= validationError('email') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone <span class="text-danger">*</span></label>
                            <input type="tel" name="phone" class="form-control <?= hasError('phone') ?>"
                                   value="<?= e(old('phone') ?: $profileUser['phone']) ?>" required>
                            <?= validationError('phone') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Gender <span class="text-danger">*</span></label>
                            <select name="gender" class="form-select <?= hasError('gender') ?>" required>
                                <option value="">Select gender</option>
                                <?php foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $val => $label): ?>
                                <option value="<?= $val ?>" <?= ($profileUser['gender'] === $val) ? 'selected' : '' ?>>
                                    <?= $label ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?= validationError('gender') ?>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i>Save Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Change Password -->
        <div class="card" id="change-password">
            <div class="card-header"><i class="bi bi-key me-2"></i>Change Password</div>
            <div class="card-body">
                <form action="<?= url('profile/password') ?>" method="POST" novalidate>
                    <?= csrfField() ?>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Current Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="current_password"
                                       class="form-control" placeholder="••••••••" required>
                                <button type="button" class="btn btn-light border" onclick="togglePwField(this)">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">New Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="new_password" id="new_password"
                                       class="form-control" placeholder="Min. 8 characters" required>
                                <button type="button" class="btn btn-light border" onclick="togglePwField(this)">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="mt-1">
                                <div id="pw-strength-bar" style="height:4px;border-radius:2px;transition:all .3s;background:#dee2e6;"></div>
                                <small id="pw-strength-label" class="text-muted"></small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="new_password_confirmation"
                                       class="form-control" placeholder="Repeat new password" required>
                                <button type="button" class="btn btn-light border" onclick="togglePwField(this)">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-warning">
                                <i class="bi bi-shield-lock me-1"></i>Update Password
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<script>
// Avatar auto-submit
document.getElementById('avatar-input').addEventListener('change', function () {
    if (this.files[0]) {
        document.getElementById('avatar-form').submit();
    }
});

// Toggle password visibility
function togglePwField(btn) {
    const input = btn.previousElementSibling;
    const icon  = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}

// Password strength meter
document.getElementById('new_password').addEventListener('input', function () {
    const val = this.value;
    const bar = document.getElementById('pw-strength-bar');
    const lbl = document.getElementById('pw-strength-label');
    let score = 0;
    if (val.length >= 8)         score++;
    if (/[A-Z]/.test(val))       score++;
    if (/[a-z]/.test(val))       score++;
    if (/\d/.test(val))          score++;
    if (/[\W_]/.test(val))       score++;

    const levels = [
        { color: '#dc3545', label: 'Very Weak',  width: '20%' },
        { color: '#fd7e14', label: 'Weak',        width: '40%' },
        { color: '#ffc107', label: 'Fair',         width: '60%' },
        { color: '#20c997', label: 'Good',         width: '80%' },
        { color: '#198754', label: 'Strong',       width: '100%' },
    ];

    if (val.length === 0) { bar.style.width = '0'; lbl.textContent = ''; return; }
    const l = levels[Math.min(score - 1, 4)];
    bar.style.background = l.color;
    bar.style.width      = l.width;
    lbl.textContent      = l.label;
    lbl.style.color      = l.color;
});
</script>
