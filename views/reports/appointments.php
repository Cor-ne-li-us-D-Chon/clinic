<?php /** @var array $data */ /** @var array $filters */ ?>

<?php require VIEWS_PATH . '/reports/_filters.php'; ?>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card text-center"><div class="card-body">
            <div class="fs-3 fw-bold text-primary"><?= number_format($data['total']) ?></div>
            <div class="text-muted">Total</div>
        </div></div>
    </div>
    <?php foreach ($data['by_status'] as $s): ?>
    <div class="col-md-3">
        <div class="card text-center"><div class="card-body">
            <div class="fs-3 fw-bold"><?= number_format($s['cnt']) ?></div>
            <div class="text-muted text-capitalize"><?= str_replace('_',' ',$s['status']) ?></div>
        </div></div>
    </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Appointments</span>
        <a href="<?= url('reports/export/excel?type=appointments&date_from='.$filters['date_from'].'&date_to='.$filters['date_to']) ?>"
           class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead><tr><th>Reference</th><th>Patient</th><th>Doctor</th><th>Date</th><th>Type</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($data['rows'] as $a): ?>
                <tr>
                    <td><code class="small"><?= e($a['reference_no']) ?></code></td>
                    <td><?= e($a['patient_name']??'—') ?></td>
                    <td>Dr. <?= e($a['doctor_name']??'—') ?></td>
                    <td><?= formatDate($a['appointment_date']) ?></td>
                    <td><small class="text-capitalize"><?= str_replace('_',' ',$a['type']) ?></small></td>
                    <td><?= statusBadge($a['status']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($data['rows'])): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No data for selected period.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
