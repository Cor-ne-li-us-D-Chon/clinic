<?php /** @var array $roles */ ?>

<div class="page-header">
    <h4><i class="bi bi-person-plus me-2 text-primary"></i>Create User</h4>
    <a href="<?= url('admin/users') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<div class="row justify-content-center">
<div class="col-lg-8">
<div class="card">
    <div class="card-header">User Details</div>
    <div class="card-body">
        <form action="<?= url('admin/users/store') ?>" method="POST" enctype="multipart/form-data" novalidate>
            <?= csrfField() ?>

            <!-- Photo Preview -->
            <div class="text-center mb-4">
                <div class="position-relative d-inline-block">
                    <img id="photo-preview"
                         src="<?= asset('images/default-avatar.png') ?>"
                         alt="Preview"
                         class="rounded-circle border"
                         style="width:90px;height:90px;object-fit:cover;background:#eee;">
                    <label for="photo" class="position-absolute bottom-0 end-0 btn btn-sm btn-primary rounded-circle p-1"
                           style="width:28px;height:28px;cursor:pointer;">
                        <i class="bi bi-camera" style="font-size:12px;"></i>
                    </label>
                </div>
                <input type="file" id="photo" name="photo" class="d-none"
                       accept=".jpg,.jpeg,.png,.webp" data-preview="photo-preview">
                <div class="text-muted mt-1" style="font-size:11px;">Optional. Max 5MB.</div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control <?= hasError('name') ?>"
                           value="<?= e(old('name')) ?>" placeholder="e.g. Alice Mukamana" required>
                    <?= validationError('name') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email Address <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control <?= hasError('email') ?>"
                           value="<?= e(old('email')) ?>" placeholder="user@clinic.rw" required>
                    <?= validationError('email') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Phone <span class="text-danger">*</span></label>
                    <input type="tel" name="phone" class="form-control <?= hasError('phone') ?>"
                           value="<?= e(old('phone')) ?>" placeholder="+250788000000" required>
                    <?= validationError('phone') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Role <span class="text-danger">*</span></label>
                    <select name="role_id" class="form-select <?= hasError('role_id') ?>" required>
                        <option value="">Select role</option>
                        <?php foreach ($roles as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= old('role_id') == $r['id'] ? 'selected' : '' ?>>
                            <?= e($r['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?= validationError('role_id') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Gender <span class="text-danger">*</span></label>
                    <select name="gender" class="form-select <?= hasError('gender') ?>" required>
                        <option value="">Select gender</option>
                        <option value="male"   <?= old('gender') === 'male'   ? 'selected' : '' ?>>Male</option>
                        <option value="female" <?= old('gender') === 'female' ? 'selected' : '' ?>>Female</option>
                        <option value="other"  <?= old('gender') === 'other'  ? 'selected' : '' ?>>Other</option>
                    </select>
                    <?= validationError('gender') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        <option value="active"   <?= old('status') !== 'inactive' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= old('status') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <div class="col-12"><hr class="my-1"><h6 class="text-muted">Password</h6></div>
                <div class="col-md-6">
                    <label class="form-label">Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" name="password" id="password"
                               class="form-control <?= hasError('password') ?>"
                               placeholder="Min. 8 characters" required>
                        <button type="button" class="btn btn-light border" onclick="togglePwField(this)">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <?= validationError('password') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" name="password_confirmation"
                               class="form-control" placeholder="Repeat password" required>
                        <button type="button" class="btn btn-light border" onclick="togglePwField(this)">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-person-plus me-1"></i>Create User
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
