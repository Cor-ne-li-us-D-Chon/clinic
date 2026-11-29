<?php /** @var array $account */ /** @var array $appointments */ /** @var array $notifications */ ?>

<div class="d-flex align-items-center gap-2 mb-4 flex-wrap">
    <a href="<?= url('admin/portal-accounts') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i>
    </a>
    <h4 class="mb-0 fw-bold"><?= e($account['name']) ?></h4>
    <?php
    $sc = ['pending'=>'warning','active'=>'success','suspended'=>'danger'];
    $s  = $account['status'];
    ?>
    <span class="badge bg-<?= $sc[$s]??'secondary' ?> ms-1"><?= ucfirst($s) ?></span>
</div>

<div class="row g-3">

    <!-- Left: account details -->
    <div class="col-lg-4">

        <div class="card mb-3">
            <div class="card-header fw-semibold">
                <i class="bi bi-person me-2 text-primary"></i>Patient Details
            </div>
            <div class="card-body text-center pb-2">
                <img src="<?= avatarUrl($account['photo'] ?? null, $account['name']) ?>"
                     class="rounded-circle mb-2" style="width:72px;height:72px;object-fit:cover;border:3px solid #e5e7eb;">
                <h6 class="fw-bold mb-0"><?= e($account['name']) ?></h6>
                <div class="text-muted small"><?= e($account['patient_code']) ?></div>
            </div>
            <div class="card-body pt-0" style="font-size:13px;">
                <dl class="row mb-0">
                    <dt class="col-5 text-muted fw-normal">Portal Email</dt>
                    <dd class="col-7 mb-1"><?= e($account['email']) ?></dd>
                    <dt class="col-5 text-muted fw-normal">Phone</dt>
                    <dd class="col-7 mb-1"><?= e($account['phone'] ?? '—') ?></dd>
                    <dt class="col-5 text-muted fw-normal">Gender</dt>
                    <dd class="col-7 mb-1 text-capitalize"><?= e($account['gender'] ?? '—') ?></dd>
                    <dt class="col-5 text-muted fw-normal">DOB</dt>
                    <dd class="col-7 mb-1"><?= formatDate($account['date_of_birth'] ?? '') ?></dd>
                    <dt class="col-5 text-muted fw-normal">Blood</dt>
                    <dd class="col-7 mb-1"><?= e($account['blood_group'] ?? '—') ?></dd>
                    <dt class="col-5 text-muted fw-normal">Registered</dt>
                    <dd class="col-7 mb-1"><?= formatDate($account['created_at']) ?></dd>
                    <dt class="col-5 text-muted fw-normal">Last Login</dt>
                    <dd class="col-7 mb-1"><?= $account['last_login_at'] ? timeAgo($account['last_login_at']) : 'Never' ?></dd>
                    <?php if ($account['approved_by_name']): ?>
                    <dt class="col-5 text-muted fw-normal">Approved by</dt>
                    <dd class="col-7 mb-1"><?= e($account['approved_by_name']) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>

        <!-- Actions card -->
        <div class="card">
            <div class="card-header fw-semibold">Actions</div>
            <div class="card-body d-grid gap-2">

                <?php if ($account['status'] === 'pending'): ?>
                <form method="POST" action="<?= url('admin/portal-accounts/'.$account['id'].'/approve') ?>">
                    <?= csrfField() ?>
                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-check-circle me-1"></i>Approve Account
                    </button>
                </form>
                <?php endif; ?>

                <?php if ($account['status'] === 'active'): ?>
                <form method="POST" action="<?= url('admin/portal-accounts/'.$account['id'].'/suspend') ?>">
                    <?= csrfField() ?>
                    <button type="submit" class="btn btn-warning w-100"
                            onclick="return confirm('Suspend portal access for this patient?')">
                        <i class="bi bi-pause-circle me-1"></i>Suspend
                    </button>
                </form>
                <?php endif; ?>

                <?php if ($account['status'] === 'suspended'): ?>
                <form method="POST" action="<?= url('admin/portal-accounts/'.$account['id'].'/activate') ?>">
                    <?= csrfField() ?>
                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-play-circle me-1"></i>Reactivate
                    </button>
                </form>
                <?php endif; ?>

                <a href="<?= url('patients/'.$account['patient_id']) ?>" class="btn btn-outline-info">
                    <i class="bi bi-person-lines-fill me-1"></i>View Patient Record
                </a>

                <hr class="my-1">

                <button class="btn btn-outline-danger"
                        onclick="if(confirm('Permanently delete this portal account?')) document.getElementById('del-form').submit();">
                    <i class="bi bi-trash me-1"></i>Delete Portal Account
                </button>
                <form id="del-form" action="<?= url('admin/portal-accounts/'.$account['id']) ?>" method="POST" class="d-none">
                    <?= csrfField() ?><?= method('DELETE') ?>
                </form>
            </div>
        </div>

    </div>

    <!-- Right: activity -->
    <div class="col-lg-8">

        <!-- Recent appointments -->
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-calendar-check me-2 text-primary"></i>Appointments</span>
                <a href="<?= url('patients/'.$account['patient_id']) ?>" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($appointments)): ?>
                <div class="text-center text-muted py-4">No appointments yet.</div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0 align-middle">
                        <thead>
                            <tr><th>Reference</th><th>Doctor</th><th>Date</th><th>Type</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($appointments as $a): ?>
                        <tr>
                            <td><code class="small text-primary"><?= e($a['reference_no']) ?></code></td>
                            <td><small>Dr. <?= e($a['doctor_name'] ?? '—') ?></small></td>
                            <td><small><?= formatDate($a['appointment_date']) ?></small></td>
                            <td><small class="text-capitalize"><?= str_replace('_',' ',$a['type']) ?></small></td>
                            <td><?= statusBadge($a['status']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Portal notifications sent -->
        <div class="card">
            <div class="card-header fw-semibold">
                <i class="bi bi-bell me-2 text-primary"></i>Portal Notifications
            </div>
            <div class="card-body p-0">
                <?php if (empty($notifications)): ?>
                <div class="text-center text-muted py-4">No notifications sent.</div>
                <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($notifications as $n): ?>
                    <li class="list-group-item d-flex gap-3 py-2 px-3 <?= $n['is_read'] ? '' : 'bg-light' ?>">
                        <div style="width:32px;height:32px;border-radius:8px;background:rgba(14,165,233,0.1);
                                    color:#0ea5e9;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi bi-<?= e($n['icon'] ?? 'bell') ?>" style="font-size:.85rem;"></i>
                        </div>
                        <div class="flex-fill overflow-hidden">
                            <div class="fw-semibold text-truncate" style="font-size:12.5px;"><?= e($n['title']) ?></div>
                            <div class="text-muted text-truncate" style="font-size:12px;"><?= e($n['message']) ?></div>
                        </div>
                        <small class="text-muted flex-shrink-0"><?= timeAgo($n['created_at']) ?></small>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>
