<?php
/** Doctor form partial */
$isEdit = isset($doctor);
$old    = fn(string $k, $def='') => $isEdit ? ($doctor[$k] ?? $def) : old($k, $def);
?>
<form method="POST" action="<?= $isEdit ? url('doctors/'.$doctor['id'].'/update') : url('doctors/store') ?>"
      enctype="multipart/form-data" novalidate>
    <?= csrfField() ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-person-badge me-2 text-primary"></i>Doctor Information</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control <?= hasError('name') ?>"
                                   value="<?= e($old('name')) ?>" required>
                            <?= validationError('name') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= e($old('email')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Phone <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control <?= hasError('phone') ?>"
                                   value="<?= e($old('phone')) ?>" required>
                            <?= validationError('phone') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Gender <span class="text-danger">*</span></label>
                            <select name="gender" class="form-select" required>
                                <option value="">Select…</option>
                                <?php foreach (['male','female','other'] as $g): ?>
                                <option value="<?= $g ?>" <?= $old('gender')===$g?'selected':'' ?>><?= ucfirst($g) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control" value="<?= e($old('date_of_birth')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Specialization <span class="text-danger">*</span></label>
                            <input type="text" name="specialization" class="form-control <?= hasError('specialization') ?>"
                                   value="<?= e($old('specialization')) ?>" required>
                            <?= validationError('specialization') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Department</label>
                            <select name="department_id" class="form-select">
                                <option value="">None</option>
                                <?php foreach ($departments as $dep): ?>
                                <option value="<?= $dep['id'] ?>" <?= $old('department_id')==$dep['id']?'selected':'' ?>><?= e($dep['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Qualification</label>
                            <input type="text" name="qualification" class="form-control" value="<?= e($old('qualification')) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Experience (years)</label>
                            <input type="number" name="experience_years" class="form-control" min="0" max="60"
                                   value="<?= e($old('experience_years',0)) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Consultation Fee (RWF) <span class="text-danger">*</span></label>
                            <input type="number" name="consultation_fee" class="form-control <?= hasError('consultation_fee') ?>"
                                   min="0" step="100" value="<?= e($old('consultation_fee',0)) ?>" required>
                            <?= validationError('consultation_fee') ?>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Bio</label>
                            <textarea name="bio" class="form-control" rows="3"><?= e($old('bio')) ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <input type="text" name="address" class="form-control" value="<?= e($old('address')) ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-camera me-2"></i>Photo</div>
                <div class="card-body text-center">
                    <img id="photo-preview"
                         src="<?= $isEdit && $doctor['photo'] ? avatarUrl($doctor['photo'],$doctor['name']) : avatarUrl(null,'D') ?>"
                         class="rounded-circle mb-3" style="width:100px;height:100px;object-fit:cover;">
                    <div>
                        <label class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-upload me-1"></i>Upload Photo
                            <input type="file" name="photo" accept="image/*" class="d-none" id="photo-input">
                        </label>
                    </div>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-header fw-semibold">Status</div>
                <div class="card-body">
                    <select name="status" class="form-select">
                        <option value="active"   <?= $old('status','active')==='active'   ?'selected':'' ?>>Active</option>
                        <option value="inactive" <?= $old('status','active')==='inactive' ?'selected':'' ?>>Inactive</option>
                        <option value="on_leave" <?= $old('status','active')==='on_leave' ?'selected':'' ?>>On Leave</option>
                    </select>
                </div>
            </div>
            <div class="card">
                <div class="card-body d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Update Doctor' : 'Add Doctor' ?>
                    </button>
                    <a href="<?= $isEdit ? url('doctors/'.$doctor['id']) : url('doctors') ?>" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
<script>
document.getElementById('photo-input').addEventListener('change', function() {
    const file = this.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = e => document.getElementById('photo-preview').src = e.target.result;
        reader.readAsDataURL(file);
    }
});
</script>
