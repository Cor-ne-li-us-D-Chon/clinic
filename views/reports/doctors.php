<?php /** @var array $data */ ?>

<div class="card">
    <div class="card-header fw-semibold"><i class="bi bi-person-badge me-2 text-primary"></i>Doctor Performance</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Doctor</th><th>Specialization</th><th>Department</th><th>Total Appts</th><th>Completed</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($data as $d): ?>
                <tr>
                    <td><a href="<?= url('doctors/'.$d['id']) ?>" class="fw-semibold text-decoration-none"><?= e($d['name']) ?></a></td>
                    <td><?= e($d['specialization']??'—') ?></td>
                    <td><?= e($d['department_name']??'—') ?></td>
                    <td><?= number_format($d['total_appointments']) ?></td>
                    <td><?= number_format($d['completed']) ?></td>
                    <td><?= statusBadge($d['status']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($data)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No doctors found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
