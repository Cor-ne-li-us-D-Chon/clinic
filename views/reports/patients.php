<?php /** @var array $data */ /** @var array $filters */ ?>

<?php require VIEWS_PATH . '/reports/_filters.php'; ?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body">
                <div class="fs-3 fw-bold text-primary"><?= number_format($data['total']) ?></div>
                <div class="text-muted">Total Patients</div>
            </div>
        </div>
    </div>
    <?php foreach ($data['by_gender'] as $g): ?>
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body">
                <div class="fs-3 fw-bold"><?= number_format($g['cnt']) ?></div>
                <div class="text-muted text-capitalize"><?= e($g['gender']) ?></div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Patient List</span>
        <div class="d-flex gap-2">
            <a href="<?= url('reports/export/excel?type=patients&date_from='.$filters['date_from'].'&date_to='.$filters['date_to']) ?>"
               class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
            <a href="<?= url('reports/export/pdf?type=patients&date_from='.$filters['date_from'].'&date_to='.$filters['date_to']) ?>"
               class="btn btn-sm btn-outline-danger" target="_blank"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead><tr><th>Patient ID</th><th>Name</th><th>Phone</th><th>Gender</th><th>Age</th><th>Status</th><th>Registered</th></tr></thead>
                <tbody>
                <?php foreach ($data['rows'] as $p): ?>
                <tr>
                    <td><code class="small"><?= e($p['patient_id']) ?></code></td>
                    <td><a href="<?= url('patients/'.$p['id']) ?>"><?= e($p['name']) ?></a></td>
                    <td><?= e($p['phone']) ?></td>
                    <td class="text-capitalize"><?= e($p['gender']) ?></td>
                    <td><?= calculateAge($p['date_of_birth']) ?></td>
                    <td><?= statusBadge($p['status']) ?></td>
                    <td><?= formatDate($p['created_at']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($data['rows'])): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No data for selected period.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
