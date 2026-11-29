<?php /** Patient form partial — used by create.php and edit.php */
$isEdit  = isset($patient);
$old     = fn(string $k, $def='') => $isEdit ? ($patient[$k] ?? $def) : old($k, $def);
$bloodGroups = ['A+','A-','B+','B-','AB+','AB-','O+','O-','Unknown'];
?>

<form method="POST" action="<?= $isEdit ? url('patients/'.$patient['id'].'/update') : url('patients/store') ?>"
      enctype="multipart/form-data" novalidate>
    <?= csrfField() ?>

    <div class="row g-4">

        <!-- ── Left Column ── -->
        <div class="col-lg-8">

            <!-- Personal Info -->
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-person me-2 text-primary"></i>Personal Information</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control <?= hasError('name') ?>"
                                   value="<?= e($old('name')) ?>" required>
                            <?= validationError('name') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control <?= hasError('email') ?>"
                                   value="<?= e($old('email')) ?>">
                            <?= validationError('email') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Phone <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control <?= hasError('phone') ?>"
                                   value="<?= e($old('phone')) ?>" required>
                            <?= validationError('phone') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Alternate Phone</label>
                            <input type="text" name="phone_alt" class="form-control"
                                   value="<?= e($old('phone_alt')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Gender <span class="text-danger">*</span></label>
                            <select name="gender" class="form-select <?= hasError('gender') ?>" required>
                                <option value="">Select…</option>
                                <?php foreach (['male','female','other'] as $g): ?>
                                <option value="<?= $g ?>" <?= $old('gender')===$g?'selected':'' ?>><?= ucfirst($g) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= validationError('gender') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date of Birth <span class="text-danger">*</span></label>
                            <input type="date" name="date_of_birth" class="form-control <?= hasError('date_of_birth') ?>"
                                   value="<?= e($old('date_of_birth')) ?>" required>
                            <?= validationError('date_of_birth') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Blood Group</label>
                            <select name="blood_group" class="form-select">
                                <option value="">Unknown</option>
                                <?php foreach ($bloodGroups as $bg): ?>
                                <option value="<?= $bg ?>" <?= $old('blood_group')===$bg?'selected':'' ?>><?= $bg ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Marital Status</label>
                            <select name="marital_status" class="form-select">
                                <option value="">Select…</option>
                                <?php foreach (['single','married','divorced','widowed','other'] as $ms): ?>
                                <option value="<?= $ms ?>" <?= $old('marital_status')===$ms?'selected':'' ?>><?= ucfirst($ms) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nationality</label>
                            <input type="text" name="nationality" class="form-control"
                                   value="<?= e($old('nationality','Rwandan')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">National ID</label>
                            <input type="text" name="national_id" class="form-control"
                                   value="<?= e($old('national_id')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Occupation</label>
                            <input type="text" name="occupation" class="form-control"
                                   value="<?= e($old('occupation')) ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Address -->
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-geo-alt me-2 text-info"></i>Address</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Street Address</label>
                            <input type="text" name="address" class="form-control" value="<?= e($old('address')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control" value="<?= e($old('city')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Province</label>
                            <select name="province" class="form-select">
                                <option value="">Select…</option>
                                <?php foreach (['Kigali City','Northern','Southern','Eastern','Western'] as $prov): ?>
                                <option value="<?= $prov ?>" <?= $old('province')===$prov?'selected':'' ?>><?= $prov ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Medical Info -->
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-heart-pulse me-2 text-danger"></i>Medical Information</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Known Allergies</label>
                            <textarea name="allergies" class="form-control" rows="2"><?= e($old('allergies')) ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Chronic Diseases</label>
                            <textarea name="chronic_diseases" class="form-control" rows="2"><?= e($old('chronic_diseases')) ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Insurance Provider</label>
                            <input type="text" name="insurance_provider" class="form-control" value="<?= e($old('insurance_provider')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Insurance Number</label>
                            <input type="text" name="insurance_number" class="form-control" value="<?= e($old('insurance_number')) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2"><?= e($old('notes')) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Emergency Contact -->
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-telephone-fill me-2 text-warning"></i>Emergency Contact</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Contact Name</label>
                            <input type="text" name="emergency_contact_name" class="form-control"
                                   value="<?= e($old('emergency_contact_name')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Contact Phone</label>
                            <input type="text" name="emergency_contact_phone" class="form-control"
                                   value="<?= e($old('emergency_contact_phone')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Relationship</label>
                            <input type="text" name="emergency_contact_relation" class="form-control"
                                   value="<?= e($old('emergency_contact_relation')) ?>">
                        </div>
                    </div>
                </div>
            </div>

        </div><!-- /col-lg-8 -->

        <!-- ── Right Column ── -->
        <div class="col-lg-4">

            <!-- Photo -->
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-camera me-2"></i>Patient Photo</div>
                <div class="card-body text-center">
                    <img id="photo-preview"
                         src="<?= $isEdit && $patient['photo'] ? avatarUrl($patient['photo'],$patient['name']) : avatarUrl(null,'P') ?>"
                         class="rounded-circle mb-3" style="width:100px;height:100px;object-fit:cover;">
                    <div>
                        <label class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-upload me-1"></i>Upload Photo
                            <input type="file" name="photo" accept="image/*" class="d-none" id="photo-input">
                        </label>
                    </div>
                    <small class="text-muted d-block mt-1">JPG, PNG, max 5MB</small>
                </div>
            </div>

            <!-- Status -->
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-toggle-on me-2"></i>Status</div>
                <div class="card-body">
                    <select name="status" class="form-select">
                        <option value="active"   <?= $old('status','active')==='active'   ?'selected':'' ?>>Active</option>
                        <option value="inactive" <?= $old('status','active')==='inactive' ?'selected':'' ?>>Inactive</option>
                        <option value="deceased" <?= $old('status','active')==='deceased' ?'selected':'' ?>>Deceased</option>
                    </select>
                </div>
            </div>

            <!-- Actions -->
            <div class="card">
                <div class="card-body d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-<?= $isEdit ? 'check-lg' : 'person-plus' ?> me-1"></i>
                        <?= $isEdit ? 'Update Patient' : 'Register Patient' ?>
                    </button>
                    <a href="<?= $isEdit ? url('patients/'.$patient['id']) : url('patients') ?>"
                       class="btn btn-outline-secondary">Cancel</a>
                </div>
            </div>

        </div><!-- /col-lg-4 -->

    </div><!-- /row -->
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
