<?php /** @var array $user */ /** @var array $roles */ ?>

<div class="page-header">
    <h4><i class="bi bi-pencil-square me-2 text-primary"></i>Edit User</h4>
    <a href="<?= url('admin/users') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<div class="row justify-content-center">
<div class="col-lg-8">
<div class="card">
    <div class="card-header">Editing: <strong><?= e($user['name']) ?></strong></div>
    <div class="card-body">
        <form action="<?= url('admin/users/' . $user['id'] . '/update') ?>" method="POST"
              enctype="multipart/form-data" novalidate>
            <?= csrfField() ?>

            <!-- Photo -->
            <div class="text-center mb-4">
                <div class="position-relative d-inline-block">
                    <img id="photo-preview"
                         src="<?= avatarUrl($user['photo'] ?? null, $user['name']) ?>"
                         alt="Avatar"
                         class="rounded-circle border"
                         style="width:90px;height:90px;object-fit:cover;">
                    <label for="photo" class="position-absolute bottom-0 end-0 btn btn-sm btn-primary rounded-circle p-1"
                           style="width:28px;height:28px;cursor:pointer;">
                        <i class="bi bi-camera" style="font-size:12px;"></i>
                    </label>
                </div>
                <input type="file" id="photo" name="photo" class="d-none"
                       accept=".jpg,.jpeg,.png,.webp" data-preview="photo-preview">
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control <?= hasError('name') ?>"
                           value="<?= e(old('name') ?: $user['name']) ?>" required>
                    <?= validationError('name') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email Address <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control <?= hasError('email') ?>"
                           value="<?= e(old('email') ?: $user['email']) ?>" required>
                    <?= validationError('email') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Phone <span class="text-danger">*</span></label>
                    <input type="tel" name="phone" class="form-control"
                           value="<?= e(old('phone') ?: $user['phone']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Role <span class="text-danger">*</span></label>
                    <select name="role_id" class="form-select" required>
                        <?php foreach ($roles as $r): ?>
                        <option value="<?= $r['id'] ?>"
                            <?= ($user['role_id'] == $r['id']) ? 'selected' : '' ?>>
                            <?= e($r['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Gender <span class="text-danger">*</span></label>
                    <select name="gender" class="form-select" required>
                        <?php foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $v => $l): ?>
                        <option value="<?= $v ?>" <?= $user['gender'] === $v ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active"   <?= $user['status'] === 'active'   ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $user['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <div class="col-12">
                    <hr class="my-1">
                    <h6 class="text-muted">Change Password
                        <small class="fw-normal">(leave blank to keep current)</small>
                    </h6>
                </div>
                <div class="col-md-6">
                    <label class="form-label">New Password</label>
                    <div class="input-group">
                        <input type="password" name="new_password" class="form-control"
                               placeholder="Leave blank to keep current">
                        <button type="button" class="btn btn-light border" onclick="togglePwField(this)">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Confirm New Password</label>
                    <div class="input-group">
                        <input type="password" name="new_password_confirmation" class="form-control"
                               placeholder="Repeat new password">
                        <button type="button" class="btn btn-light border" onclick="togglePwField(this)">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>Save Changes
                </button>
                <a href="<?= url('admin/users') ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<script>
function togglePwField(btn) {
    const input = btn.previousElementSibling;
    const icon  = btn.querySelector('i');
    input.type = input.type === 'password' ? 'text' : 'password';
    icon.className = input.type === 'text' ? 'bi bi-eye-slash' : 'bi bi-eye';
}
</script>
