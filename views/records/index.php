<?php /** @var array $paginator */ /** @var array $filters */ ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0"><i class="bi bi-file-medical me-2 text-primary"></i>Medical Records
        <span class="badge bg-secondary ms-1"><?= number_format($paginator['total']) ?></span>
    </h4>
    <a href="<?= url('records/create') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>New Record
    </a>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Patient, record #, diagnosis…"
                           value="<?= e($filters['search']) ?>">
                </div>
            </div>
            <div class="col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="<?= url('records') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Record #</th><th>Patient</th><th>Doctor</th><th>Visit Date</th><th>Diagnosis</th><th>Follow-Up</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if (empty($paginator['data'])): ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">
                        <i class="bi bi-file-medical fs-2 d-block mb-2 opacity-50"></i>No records found.
                    </td></tr>
                <?php else: foreach ($paginator['data'] as $r): ?>
                    <tr>
                        <td><code class="text-primary small"><?= e($r['record_no']) ?></code></td>
                        <td>
                            <a href="<?= url('patients/'.$r['patient_id']) ?>" class="fw-semibold text-dark text-decoration-none">
                                <?= e($r['patient_name']??'—') ?>
                            </a>
                            <div><small class="text-muted"><?= e($r['patient_code']??'') ?></small></div>
                        </td>
                        <td><small>Dr. <?= e($r['doctor_name']??'—') ?></small></td>
                        <td><?= formatDate($r['visit_date']) ?></td>
                        <td><?= e(truncate($r['diagnosis'],60)) ?></td>
                        <td><?= $r['follow_up_date'] ? '<span class="badge bg-info text-dark">'.formatDate($r['follow_up_date']).'</span>' : '—' ?></td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="<?= url('records/'.$r['id']) ?>" class="btn btn-outline-info"><i class="bi bi-eye"></i></a>
                                <a href="<?= url('records/'.$r['id'].'/edit') ?>" class="btn btn-outline-primary"><i class="bi bi-pencil"></i></a>
                            </div>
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
