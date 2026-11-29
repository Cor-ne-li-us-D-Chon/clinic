<?php /** @var array $queue */ ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-list-ol me-2 text-primary"></i>Today's Queue — <?= date('l, d F Y') ?></h4>
    <a href="<?= url('appointments/create') ?>" class="btn btn-primary btn-sm"><i class="bi bi-calendar-plus me-1"></i>Book</a>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>#</th><th>Patient</th><th>Doctor</th><th>Time</th><th>Type</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if (empty($queue)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">
                        <i class="bi bi-calendar-check fs-2 d-block mb-2 opacity-50"></i>No appointments in queue today.
                    </td></tr>
                <?php else: foreach ($queue as $i => $a): ?>
                    <tr>
                        <td class="fw-bold text-muted"><?= $i+1 ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($a['patient_name']??'—') ?></div>
                            <small class="text-muted"><?= e($a['patient_phone']??'') ?></small>
                        </td>
                        <td>
                            <div>Dr. <?= e($a['doctor_name']??'—') ?></div>
                            <small class="text-muted"><?= e($a['department_name']??'') ?></small>
                        </td>
                        <td class="fw-semibold"><?= !empty($a['appointment_time']) ? date('h:i A',strtotime($a['appointment_time'])) : '—' ?></td>
                        <td><span class="badge bg-light text-dark border" style="font-size:10px;"><?= ucfirst(str_replace('_',' ',$a['type'])) ?></span></td>
                        <td><?= statusBadge($a['status']) ?></td>
                        <td>
                            <a href="<?= url('appointments/'.$a['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                            <?php if ($a['status'] === 'pending'): ?>
                            <form method="POST" action="<?= url('appointments/'.$a['id'].'/approve') ?>" class="d-inline">
                                <?= csrfField() ?>
                                <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check"></i></button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
