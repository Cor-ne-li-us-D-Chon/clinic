<?php /** @var array $paginator */ /** @var array $filters */ ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0"><i class="bi bi-people me-2 text-primary"></i>Patients
        <span class="badge bg-secondary ms-1"><?= number_format($paginator['total']) ?></span>
    </h4>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= url('patients/export/excel' . (!empty($filters['search']) ? '?search='.urlencode($filters['search']) : '')) ?>"
           class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
        <a href="<?= url('patients/export/pdf') ?>" class="btn btn-outline-danger btn-sm" target="_blank">
            <i class="bi bi-file-earmark-pdf me-1"></i>PDF
        </a>
        <?php if (hasRole('admin','receptionist')): ?>
        <a href="<?= url('patients/create') ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-person-plus me-1"></i>Register Patient
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control"
                           placeholder="Name, phone, email, patient ID…"
                           value="<?= e($filters['search']) ?>" id="patient-search-input">
                </div>
            </div>
            <div class="col-md-2">
                <select name="gender" class="form-select form-select-sm">
                    <option value="">All Genders</option>
                    <option value="male"   <?= $filters['gender']==='male'   ? 'selected':'' ?>>Male</option>
                    <option value="female" <?= $filters['gender']==='female' ? 'selected':'' ?>>Female</option>
                    <option value="other"  <?= $filters['gender']==='other'  ? 'selected':'' ?>>Other</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="blood_group" class="form-select form-select-sm">
                    <option value="">All Blood Groups</option>
                    <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-','Unknown'] as $bg): ?>
                    <option value="<?= $bg ?>" <?= $filters['blood_group']===$bg ? 'selected':'' ?>><?= $bg ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="active"   <?= $filters['status']==='active'   ? 'selected':'' ?>>Active</option>
                    <option value="inactive" <?= $filters['status']==='inactive' ? 'selected':'' ?>>Inactive</option>
                    <option value="deceased" <?= $filters['status']==='deceased' ? 'selected':'' ?>>Deceased</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                <a href="<?= url('patients') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Patient</th>
                        <th>ID</th>
                        <th>Phone</th>
                        <th>Gender</th>
                        <th>Age</th>
                        <th>Blood</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($paginator['data'])): ?>
                    <tr><td colspan="9" class="text-center text-muted py-5">
                        <i class="bi bi-people fs-2 d-block mb-2 opacity-50"></i>No patients found.
                    </td></tr>
                <?php else: foreach ($paginator['data'] as $p): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="<?= avatarUrl($p['photo']??null, $p['name']) ?>"
                                     class="rounded-circle" style="width:36px;height:36px;object-fit:cover;">
                                <div>
                                    <a href="<?= url('patients/'.$p['id']) ?>" class="fw-semibold text-dark text-decoration-none">
                                        <?= e($p['name']) ?>
                                    </a>
                                    <?php if ($p['email']): ?>
                                    <div><small class="text-muted"><?= e($p['email']) ?></small></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><code class="text-primary"><?= e($p['patient_id']) ?></code></td>
                        <td><?= e($p['phone']) ?></td>
                        <td><span class="text-capitalize"><?= e($p['gender']) ?></span></td>
                        <td><?= calculateAge($p['date_of_birth']) ?>y</td>
                        <td><?= $p['blood_group'] ? '<span class="badge bg-danger bg-opacity-10 text-danger">'.e($p['blood_group']).'</span>' : '—' ?></td>
                        <td><?= statusBadge($p['status']) ?></td>
                        <td><small class="text-muted"><?= formatDate($p['created_at']) ?></small></td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= url('patients/'.$p['id']) ?>" class="btn btn-outline-info" title="View"><i class="bi bi-eye"></i></a>
                                <?php if (hasRole('admin','receptionist')): ?>
                                <a href="<?= url('patients/'.$p['id'].'/edit') ?>" class="btn btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                <a href="<?= url('patients/'.$p['id'].'/card') ?>" class="btn btn-outline-secondary" title="Print Card" target="_blank"><i class="bi bi-credit-card"></i></a>
                                <?php endif; ?>
                                <?php if (hasRole('admin')): ?>
                                <button class="btn btn-outline-danger delete-btn"
                                        data-id="<?= $p['id'] ?>" data-name="<?= e($p['name']) ?>" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                            <form id="del-pat-<?= $p['id'] ?>" action="<?= url('patients/'.$p['id']) ?>" method="POST" class="d-none">
                                <?= csrfField() ?><?= method('DELETE') ?>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if (($paginator['last_page']??1) > 1): ?>
    <div class="card-footer"><?= paginationLinks($paginator) ?></div>
    <?php endif; ?>
</div>

<script>
document.querySelectorAll('.delete-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        if (confirm(`Delete patient "${this.dataset.name}"? This cannot be undone.`)) {
            document.getElementById('del-pat-' + this.dataset.id).submit();
        }
    });
});
</script>
