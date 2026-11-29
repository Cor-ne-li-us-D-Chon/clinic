<?php /** @var array $record */ /** @var array $prescriptions */ ?>

<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-0 fw-bold"><?= e($record['record_no']) ?></h4>
        <div class="text-muted small">
            <?= e($record['patient_name']??'—') ?> &middot; Dr. <?= e($record['doctor_name']??'—') ?> &middot; <?= formatDate($record['visit_date']) ?>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('records/'.$record['id'].'/edit') ?>" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a href="<?= url('patients/'.$record['patient_id']) ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-person me-1"></i>Patient</a>
    </div>
</div>

<?php if ($record['is_confidential']): ?>
<div class="alert alert-warning py-2 mb-3"><i class="bi bi-lock me-2"></i>This record is marked as <strong>confidential</strong>.</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-8">

        <!-- Clinical Details -->
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-clipboard2-pulse me-2 text-danger"></i>Clinical Details</div>
            <div class="card-body" style="font-size:13px;">
                <?php $sections = [
                    'Chief Complaint' => $record['chief_complaint'],
                    'Symptoms'        => $record['symptoms'],
                    'Diagnosis'       => $record['diagnosis'],
                    'ICD-10 Code'     => $record['diagnosis_code'],
                    'Treatment'       => $record['treatment'],
                    'Clinical Notes'  => $record['clinical_notes'],
                    'Follow-Up Notes' => $record['follow_up_notes'],
                ]; ?>
                <?php foreach ($sections as $label => $val): if (!$val) continue; ?>
                <div class="mb-3">
                    <div class="text-muted fw-semibold small text-uppercase mb-1"><?= $label ?></div>
                    <div><?= nl2br(e($val)) ?></div>
                </div>
                <?php endforeach; ?>
                <?php if ($record['follow_up_date']): ?>
                <div class="alert alert-info py-2 mb-0">
                    <i class="bi bi-calendar-event me-2"></i>Follow-up scheduled: <strong><?= formatDate($record['follow_up_date']) ?></strong>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Prescriptions -->
        <?php if (!empty($prescriptions)): ?>
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-capsule me-2 text-primary"></i>Prescriptions</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Prescription #</th><th>Medicines</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php foreach ($prescriptions as $p): ?>
                        <tr>
                            <td><code><?= e($p['prescription_no']) ?></code></td>
                            <td><small><?= e($p['medicines']??'—') ?></small></td>
                            <td><?= statusBadge($p['status']) ?></td>
                            <td><small><?= formatDate($p['prescribed_date']) ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

    </div>

    <div class="col-lg-4">

        <!-- Vital Signs -->
        <?php $vitals = !empty($record['vital_signs']) ? json_decode($record['vital_signs'], true) : []; ?>
        <?php if (!empty(array_filter($vitals ?? []))): ?>
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-activity me-2 text-success"></i>Vital Signs</div>
            <div class="card-body">
                <?php $vitalLabels = ['bp'=>'Blood Pressure','temp'=>'Temperature','pulse'=>'Pulse','weight'=>'Weight','height'=>'Height','spo2'=>'SpO2']; ?>
                <dl class="row mb-0" style="font-size:13px;">
                    <?php foreach ($vitalLabels as $k => $l): if (empty($vitals[$k])) continue; ?>
                    <dt class="col-6 text-muted fw-normal"><?= $l ?></dt>
                    <dd class="col-6 mb-1 fw-semibold"><?= e($vitals[$k]) ?></dd>
                    <?php endforeach; ?>
                </dl>
            </div>
        </div>
        <?php endif; ?>

        <!-- Patient Info -->
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-person me-2 text-info"></i>Patient</div>
            <div class="card-body" style="font-size:13px;">
                <div class="fw-semibold"><?= e($record['patient_name']??'—') ?></div>
                <div class="text-muted"><?= e($record['patient_code']??'') ?></div>
                <?php if ($record['patient_dob']): ?>
                <div><?= calculateAge($record['patient_dob']) ?> years · <span class="text-capitalize"><?= e($record['patient_gender']??'') ?></span></div>
                <?php endif; ?>
                <?php if ($record['blood_group']): ?>
                <div>Blood: <span class="badge bg-danger bg-opacity-10 text-danger"><?= e($record['blood_group']) ?></span></div>
                <?php endif; ?>
                <?php if ($record['allergies']): ?>
                <div class="text-danger mt-1"><i class="bi bi-exclamation-triangle me-1"></i><?= e($record['allergies']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Actions -->
        <div class="card">
            <div class="card-body d-grid gap-2">
                <a href="<?= url('pharmacy/dispense?record_id='.$record['id'].'&patient_id='.$record['patient_id']) ?>"
                   class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-capsule me-1"></i>Dispense Medicines
                </a>
                <a href="<?= url('billing/create?patient_id='.$record['patient_id']) ?>"
                   class="btn btn-outline-success btn-sm">
                    <i class="bi bi-receipt me-1"></i>Create Invoice
                </a>
            </div>
        </div>

    </div>
</div>
