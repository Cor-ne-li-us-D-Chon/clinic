<?php
$canCancel = in_array($appointment['status'], ['pending','approved']);
$bc = ['pending'=>'portal-badge-pending','approved'=>'portal-badge-approved',
       'completed'=>'portal-badge-completed','cancelled'=>'portal-badge-cancelled',
       'rejected'=>'portal-badge-rejected','no_show'=>'portal-badge-no_show'];
?>

<div class="d-flex align-items-center gap-2 mb-4 flex-wrap">
    <a href="<?= BASE_URL ?>/portal/appointments" class="btn-portal-outline" style="padding:.35rem .75rem;font-size:12.5px;">
        <i class="bi bi-arrow-left"></i>
    </a>
    <h4 style="font-weight:800;color:var(--portal-text);margin:0;">
        Appointment &mdash;
        <code style="font-size:1rem;color:var(--portal-primary);background:var(--portal-primary-light);padding:2px 8px;border-radius:6px;">
            <?= e($appointment['reference_no']) ?>
        </code>
    </h4>
    <span class="portal-badge <?= $bc[$appointment['status']] ?? '' ?> ms-1">
        <?= ucfirst(str_replace('_',' ',$appointment['status'])) ?>
    </span>
</div>

<div class="row g-3">

    <!-- Details -->
    <div class="col-lg-8">
        <div class="portal-card mb-3">
            <div class="portal-card-header">
                <span><i class="bi bi-info-circle me-2" style="color:var(--portal-primary);"></i>Appointment Details</span>
            </div>
            <div class="portal-card-body">

                <!-- Doctor card -->
                <div class="d-flex align-items-center gap-3 p-3 mb-3"
                     style="background:var(--portal-primary-light);border-radius:10px;">
                    <img src="<?= avatarUrl($appointment['doctor_photo'] ?? null, $appointment['doctor_name']) ?>"
                         style="width:52px;height:52px;border-radius:50%;object-fit:cover;flex-shrink:0;border:2px solid var(--portal-border);">
                    <div>
                        <div style="font-weight:700;font-size:14px;color:var(--portal-text);">
                            Dr. <?= e($appointment['doctor_name'] ?? '—') ?>
                        </div>
                        <div style="font-size:12px;color:var(--portal-text-muted);">
                            <?= e($appointment['specialization'] ?? '') ?>
                            <?php if ($appointment['department_name']): ?>
                            &bull; <?= e($appointment['department_name']) ?>
                            <?php endif; ?>
                        </div>
                        <?php if ($appointment['consultation_fee']): ?>
                        <div style="font-size:12px;color:var(--portal-primary);font-weight:600;margin-top:2px;">
                            Fee: <?= formatMoney($appointment['consultation_fee']) ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-sm-4">
                        <div style="font-size:11px;color:var(--portal-text-muted);text-transform:uppercase;font-weight:600;letter-spacing:.05em;">Date</div>
                        <div style="font-weight:700;font-size:14px;color:var(--portal-text);"><?= formatDate($appointment['appointment_date']) ?></div>
                    </div>
                    <div class="col-sm-4">
                        <div style="font-size:11px;color:var(--portal-text-muted);text-transform:uppercase;font-weight:600;letter-spacing:.05em;">Time</div>
                        <div style="font-weight:700;font-size:14px;color:var(--portal-text);"><?= date('h:i A', strtotime($appointment['appointment_time'])) ?></div>
                    </div>
                    <div class="col-sm-4">
                        <div style="font-size:11px;color:var(--portal-text-muted);text-transform:uppercase;font-weight:600;letter-spacing:.05em;">Duration</div>
                        <div style="font-weight:700;font-size:14px;color:var(--portal-text);"><?= (int)$appointment['duration_minutes'] ?> min</div>
                    </div>
                    <div class="col-sm-6">
                        <div style="font-size:11px;color:var(--portal-text-muted);text-transform:uppercase;font-weight:600;letter-spacing:.05em;">Type</div>
                        <div style="font-size:13.5px;color:var(--portal-text);text-transform:capitalize;"><?= str_replace('_',' ',$appointment['type']) ?></div>
                    </div>
                    <?php if ($appointment['reason']): ?>
                    <div class="col-12">
                        <div style="font-size:11px;color:var(--portal-text-muted);text-transform:uppercase;font-weight:600;letter-spacing:.05em;">Reason</div>
                        <div style="font-size:13.5px;color:var(--portal-text);"><?= e($appointment['reason']) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if ($appointment['rejection_reason']): ?>
                    <div class="col-12">
                        <div style="font-size:11px;color:var(--portal-danger);font-weight:700;">Rejection Reason</div>
                        <div style="font-size:13px;color:var(--portal-danger);"><?= e($appointment['rejection_reason']) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if ($appointment['cancellation_reason']): ?>
                    <div class="col-12">
                        <div style="font-size:11px;color:var(--portal-text-muted);font-weight:700;">Cancellation Reason</div>
                        <div style="font-size:13px;"><?= e($appointment['cancellation_reason']) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Actions sidebar -->
    <div class="col-lg-4">
        <div class="portal-card">
            <div class="portal-card-header"><span>Actions</span></div>
            <div class="portal-card-body d-grid gap-2">

                <?php if ($appointment['status'] === 'approved'): ?>
                <div style="background:rgba(16,185,129,0.08);border-left:3px solid var(--portal-success);
                            border-radius:8px;padding:.75rem .9rem;font-size:13px;color:#065f46;">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <strong>Confirmed!</strong> Please arrive 10 minutes early.
                </div>
                <?php endif; ?>

                <?php if ($appointment['status'] === 'pending'): ?>
                <div style="background:rgba(245,158,11,0.08);border-left:3px solid var(--portal-warning);
                            border-radius:8px;padding:.75rem .9rem;font-size:13px;color:#92400e;">
                    <i class="bi bi-hourglass-split me-2"></i>
                    Your appointment is <strong>pending approval</strong> from the clinic.
                </div>
                <?php endif; ?>

                <a href="<?= BASE_URL ?>/portal/appointments/book" class="btn-portal">
                    <i class="bi bi-calendar-plus"></i> Book Another
                </a>

                <?php if ($canCancel): ?>
                <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal"
                        style="border-radius:8px;font-size:13px;font-weight:600;">
                    <i class="bi bi-x-circle me-1"></i> Cancel Appointment
                </button>
                <?php endif; ?>

                <a href="<?= BASE_URL ?>/portal/appointments" class="btn-portal-outline">
                    <i class="bi bi-arrow-left"></i> Back to List
                </a>
            </div>
        </div>
    </div>
</div>

<?php if ($canCancel): ?>
<!-- Cancel Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="<?= BASE_URL ?>/portal/appointments/<?= $appointment['id'] ?>/cancel">
            <?= csrfField() ?>
            <div class="modal-content" style="border-radius:16px;overflow:hidden;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Cancel Appointment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p style="font-size:13.5px;">Are you sure you want to cancel
                        <strong><?= e($appointment['reference_no']) ?></strong>?
                    </p>
                    <label class="form-label">Reason <span style="color:var(--portal-text-muted);font-weight:400;">(optional)</span></label>
                    <textarea name="cancellation_reason" class="form-control" rows="2"
                              placeholder="Let us know why you're cancelling…"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Keep It</button>
                    <button type="submit" class="btn btn-danger">Yes, Cancel</button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
