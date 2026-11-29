<?php /** @var array $appointment */ ?>

<div class="row g-3">
    <!-- Main Info -->
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">
                    <i class="bi bi-calendar-event me-2 text-primary"></i>
                    <?= e($appointment['reference_no']) ?>
                </span>
                <?= statusBadge($appointment['status']) ?>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="text-muted small">Patient</div>
                        <a href="<?= url('patients/'.$appointment['patient_id']) ?>" class="fw-semibold text-decoration-none">
                            <?= e($appointment['patient_name']??'—') ?>
                        </a>
                        <div class="text-muted small"><?= e($appointment['patient_code']??'') ?> · <?= e($appointment['patient_phone']??'') ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Doctor</div>
                        <div class="fw-semibold">Dr. <?= e($appointment['doctor_name']??'—') ?></div>
                        <div class="text-muted small"><?= e($appointment['specialization']??'') ?> · <?= e($appointment['department_name']??'') ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">Date</div>
                        <div class="fw-semibold"><?= formatDate($appointment['appointment_date']) ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">Time</div>
                        <div class="fw-semibold"><?= !empty($appointment['appointment_time']) ? date('h:i A',strtotime($appointment['appointment_time'])) : '—' ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">Duration</div>
                        <div class="fw-semibold"><?= (int)$appointment['duration_minutes'] ?> min</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">Type</div>
                        <div class="fw-semibold text-capitalize"><?= str_replace('_',' ',$appointment['type']) ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">Consultation Fee</div>
                        <div class="fw-semibold"><?= formatMoney($appointment['consultation_fee']??0) ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">Booked By</div>
                        <div class="fw-semibold"><?= e($appointment['booked_by_name']??'—') ?></div>
                    </div>
                    <?php if ($appointment['reason']): ?>
                    <div class="col-12">
                        <div class="text-muted small">Reason</div>
                        <div><?= e($appointment['reason']) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if ($appointment['notes']): ?>
                    <div class="col-12">
                        <div class="text-muted small">Notes</div>
                        <div><?= e($appointment['notes']) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if ($appointment['rejection_reason']): ?>
                    <div class="col-12">
                        <div class="text-danger small">Rejection Reason</div>
                        <div class="text-danger"><?= e($appointment['rejection_reason']) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if ($appointment['cancellation_reason']): ?>
                    <div class="col-12">
                        <div class="text-muted small">Cancellation Reason</div>
                        <div><?= e($appointment['cancellation_reason']) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header fw-semibold">Actions</div>
            <div class="card-body d-grid gap-2">

                <?php if ($appointment['status'] === 'pending' && hasRole('admin','receptionist','doctor')): ?>
                <form method="POST" action="<?= url('appointments/'.$appointment['id'].'/approve') ?>">
                    <?= csrfField() ?>
                    <button type="submit" class="btn btn-success w-100"><i class="bi bi-check-circle me-1"></i>Approve</button>
                </form>
                <?php endif; ?>

                <?php if ($appointment['status'] === 'approved' && hasRole('admin','doctor')): ?>
                <form method="POST" action="<?= url('appointments/'.$appointment['id'].'/complete') ?>">
                    <?= csrfField() ?>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2-all me-1"></i>Mark Completed</button>
                </form>
                <?php endif; ?>

                <?php if (in_array($appointment['status'],['pending','approved'])): ?>
                <a href="<?= url('appointments/'.$appointment['id'].'/edit') ?>" class="btn btn-outline-primary">
                    <i class="bi bi-pencil me-1"></i>Edit
                </a>

                <!-- Reject -->
                <button class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#rejectModal">
                    <i class="bi bi-x-circle me-1"></i>Reject
                </button>

                <!-- Cancel -->
                <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal">
                    <i class="bi bi-slash-circle me-1"></i>Cancel
                </button>
                <?php endif; ?>

                <?php if ($appointment['status'] === 'completed'): ?>
                <a href="<?= url('records/create?appointment_id='.$appointment['id'].'&patient_id='.$appointment['patient_id'].'&doctor_id='.$appointment['doctor_id']) ?>"
                   class="btn btn-outline-info">
                    <i class="bi bi-file-medical me-1"></i>Add Medical Record
                </a>
                <a href="<?= url('billing/create?appointment_id='.$appointment['id'].'&patient_id='.$appointment['patient_id']) ?>"
                   class="btn btn-outline-success">
                    <i class="bi bi-receipt me-1"></i>Create Invoice
                </a>
                <?php endif; ?>

                <a href="<?= url('appointments') ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Back to List
                </a>

                <?php if (hasRole('admin', 'receptionist')): ?>
                <hr class="my-1">
                <button class="btn btn-danger"
                        data-bs-toggle="modal" data-bs-target="#deleteModal">
                    <i class="bi bi-trash me-1"></i>Delete Appointment
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="<?= url('appointments/'.$appointment['id'].'/reject') ?>">
            <?= csrfField() ?>
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Reject Appointment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <label class="form-label">Reason for Rejection</label>
                    <textarea name="rejection_reason" class="form-control" rows="3" required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Reject</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Cancel Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="<?= url('appointments/'.$appointment['id'].'/cancel') ?>">
            <?= csrfField() ?>
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Cancel Appointment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <label class="form-label">Reason for Cancellation</label>
                    <textarea name="cancellation_reason" class="form-control" rows="3"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Confirm Cancel</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if (hasRole('admin', 'receptionist')): ?>
<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel">
    <div class="modal-dialog">
        <form method="POST" action="<?= url('appointments/'.$appointment['id']) ?>">
            <?= csrfField() ?>
            <?= method('DELETE') ?>
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title text-danger" id="deleteModalLabel">
                        <i class="bi bi-exclamation-triangle me-2"></i>Delete Appointment
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body pt-2">
                    <p class="mb-1">You are about to permanently delete appointment:</p>
                    <p class="fw-bold mb-3">
                        <code><?= e($appointment['reference_no']) ?></code>
                        &mdash; <?= e($appointment['patient_name'] ?? '—') ?>
                    </p>
                    <div class="alert alert-danger py-2 mb-0" role="alert">
                        <i class="bi bi-exclamation-circle me-1"></i>
                        This action cannot be undone.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash me-1"></i>Yes, Delete
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
