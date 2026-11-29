<?php /** @var array $paginator */ /** @var array $filters */ /** @var array $departments */ ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0"><i class="bi bi-person-badge me-2 text-primary"></i>Doctors
        <span class="badge bg-secondary ms-1"><?= number_format($paginator['total']) ?></span>
    </h4>
    <?php if (hasRole('admin')): ?>
    <a href="<?= url('doctors/create') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-person-plus me-1"></i>Add Doctor
    </a>
    <?php endif; ?>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Name, specialization, ID…"
                           value="<?= e($filters['search']) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="department_id" class="form-select form-select-sm">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= $filters['department_id']==$d['id']?'selected':'' ?>><?= e($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="active"   <?= $filters['status']==='active'   ?'selected':'' ?>>Active</option>
                    <option value="inactive" <?= $filters['status']==='inactive' ?'selected':'' ?>>Inactive</option>
                    <option value="on_leave" <?= $filters['status']==='on_leave' ?'selected':'' ?>>On Leave</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="<?= url('doctors') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Grid -->
<div class="row g-3">
<?php if (empty($paginator['data'])): ?>
    <div class="col-12 text-center text-muted py-5">
        <i class="bi bi-person-badge fs-2 d-block mb-2 opacity-50"></i>No doctors found.
    </div>
<?php else: foreach ($paginator['data'] as $doc): ?>
    <div class="col-md-6 col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-start gap-3">
                    <img src="<?= avatarUrl($doc['photo']??null, $doc['name']) ?>"
                         class="rounded-circle flex-shrink-0" style="width:56px;height:56px;object-fit:cover;">
                    <div class="flex-fill overflow-hidden">
                        <a href="<?= url('doctors/'.$doc['id']) ?>" class="fw-bold text-dark text-decoration-none d-block text-truncate">
                            <?= e($doc['name']) ?>
                        </a>
                        <div class="text-primary small"><?= e($doc['specialization']??'—') ?></div>
                        <div class="text-muted small"><?= e($doc['department_name']??'—') ?></div>
                        <div class="d-flex align-items-center gap-2 mt-1">
                            <?= statusBadge($doc['status']) ?>
                            <small class="text-muted"><code><?= e($doc['doctor_id']) ?></code></small>
                        </div>
                    </div>
                </div>
                <hr class="my-2">
                <div class="row g-1 text-center" style="font-size:12px;">
                    <div class="col-4">
                        <div class="text-muted">Fee</div>
                        <div class="fw-semibold"><?= formatMoney($doc['consultation_fee']) ?></div>
                    </div>
                    <div class="col-4">
                        <div class="text-muted">Exp.</div>
                        <div class="fw-semibold"><?= (int)$doc['experience_years'] ?>y</div>
                    </div>
                    <div class="col-4">
                        <div class="text-muted">Phone</div>
                        <div class="fw-semibold text-truncate"><?= e($doc['phone']??'—') ?></div>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex gap-1 justify-content-end">
                <a href="<?= url('doctors/'.$doc['id']) ?>" class="btn btn-sm btn-outline-info"><i class="bi bi-eye"></i></a>
                <?php if (hasRole('admin','receptionist')): ?>
                <a href="<?= url('doctors/'.$doc['id'].'/schedule') ?>" class="btn btn-sm btn-outline-secondary" title="Schedule"><i class="bi bi-calendar3"></i></a>
                <a href="<?= url('doctors/'.$doc['id'].'/edit') ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                <?php endif; ?>
                <?php if (hasRole('admin')): ?>
                <button class="btn btn-sm btn-outline-danger delete-btn" data-id="<?= $doc['id'] ?>" data-name="<?= e($doc['name']) ?>"><i class="bi bi-trash"></i></button>
                <form id="del-doc-<?= $doc['id'] ?>" action="<?= url('doctors/'.$doc['id']) ?>" method="POST" class="d-none">
                    <?= csrfField() ?><?= method('DELETE') ?>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endforeach; endif; ?>
</div>

<?php if (($paginator['last_page']??1) > 1): ?>
<div class="mt-3"><?= paginationLinks($paginator) ?></div>
<?php endif; ?>

<script>
document.querySelectorAll('.delete-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        if (confirm(`Delete doctor "${this.dataset.name}"?`)) {
            document.getElementById('del-doc-' + this.dataset.id).submit();
        }
    });
});
</script>
