<?php /** @var array $patient */ /** @var array $appointments */ /** @var array $medicalRecords */ /** @var array $invoices */ ?>

<!-- Header -->
<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
    <div class="d-flex align-items-center gap-3">
        <img src="<?= avatarUrl($patient['photo']??null, $patient['name']) ?>"
             class="rounded-circle" style="width:64px;height:64px;object-fit:cover;">
        <div>
            <h4 class="mb-0 fw-bold"><?= e($patient['name']) ?></h4>
            <div class="text-muted">
                <code><?= e($patient['patient_id']) ?></code> &middot;
                <?= calculateAge($patient['date_of_birth']) ?> years &middot;
                <span class="text-capitalize"><?= e($patient['gender']) ?></span>
                <?php if ($patient['blood_group']): ?>
                &middot; <span class="badge bg-danger bg-opacity-10 text-danger"><?= e($patient['blood_group']) ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= url('patients/'.$patient['id'].'/card') ?>" class="btn btn-outline-secondary btn-sm" target="_blank">
            <i class="bi bi-credit-card me-1"></i>Print Card
        </a>
        <a href="<?= url('appointments/create?patient_id='.$patient['id']) ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-calendar-plus me-1"></i>Book Appointment
        </a>
        <?php if (hasRole('admin','receptionist')): ?>
        <a href="<?= url('patients/'.$patient['id'].'/edit') ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil me-1"></i>Edit
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Status alert -->
<?php if ($patient['status'] !== 'active'): ?>
<div class="alert alert-<?= $patient['status']==='deceased'?'dark':'warning' ?> py-2 mb-3">
    <i class="bi bi-exclamation-triangle me-2"></i>
    Patient status: <strong class="text-capitalize"><?= e($patient['status']) ?></strong>
</div>
<?php endif; ?>

<div class="row g-3">

    <!-- Left: Details -->
    <div class="col-lg-4">

        <!-- Personal Info -->
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-person me-2 text-primary"></i>Personal Details</div>
            <div class="card-body">
                <?php $rows = [
                    ['Phone',       $patient['phone']],
                    ['Alt Phone',   $patient['phone_alt']??null],
                    ['Email',       $patient['email']??null],
                    ['DOB',         formatDate($patient['date_of_birth']).' ('.calculateAge($patient['date_of_birth']).'y)'],
                    ['Marital',     $patient['marital_status']??null],
                    ['Nationality', $patient['nationality']??null],
                    ['National ID', $patient['national_id']??null],
                    ['Occupation',  $patient['occupation']??null],
                    ['City',        $patient['city']??null],
                    ['Province',    $patient['province']??null],
                ]; ?>
                <dl class="row mb-0" style="font-size:13px;">
                    <?php foreach ($rows as [$label, $val]): if (!$val) continue; ?>
                    <dt class="col-5 text-muted fw-normal"><?= $label ?></dt>
                    <dd class="col-7 mb-1"><?= e($val) ?></dd>
                    <?php endforeach; ?>
                </dl>
            </div>
        </div>

        <!-- Medical Info -->
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-heart-pulse me-2 text-danger"></i>Medical Info</div>
            <div class="card-body" style="font-size:13px;">
                <?php if ($patient['allergies']): ?>
                <div class="mb-2"><strong>Allergies:</strong><br><span class="text-danger"><?= e($patient['allergies']) ?></span></div>
                <?php endif; ?>
                <?php if ($patient['chronic_diseases']): ?>
                <div class="mb-2"><strong>Chronic Diseases:</strong><br><?= e($patient['chronic_diseases']) ?></div>
                <?php endif; ?>
                <?php if ($patient['insurance_provider']): ?>
                <div class="mb-1"><strong>Insurance:</strong> <?= e($patient['insurance_provider']) ?></div>
                <div><strong>Policy #:</strong> <?= e($patient['insurance_number']??'—') ?></div>
                <?php endif; ?>
                <?php if (!$patient['allergies'] && !$patient['chronic_diseases'] && !$patient['insurance_provider']): ?>
                <span class="text-muted">No medical info recorded.</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Emergency Contact -->
        <?php if ($patient['emergency_contact_name']): ?>
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-telephone-fill me-2 text-warning"></i>Emergency Contact</div>
            <div class="card-body" style="font-size:13px;">
                <div class="fw-semibold"><?= e($patient['emergency_contact_name']) ?></div>
                <div class="text-muted"><?= e($patient['emergency_contact_relation']??'') ?></div>
                <div><?= e($patient['emergency_contact_phone']??'') ?></div>
            </div>
        </div>
        <?php endif; ?>

    </div><!-- /col-lg-4 -->

    <!-- Right: Tabs -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header p-0">
                <ul class="nav nav-tabs card-header-tabs px-3" id="patientTabs">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#tab-appointments">
                            <i class="bi bi-calendar-check me-1"></i>Appointments
                            <span class="badge bg-secondary ms-1"><?= count($appointments) ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#tab-records">
                            <i class="bi bi-file-medical me-1"></i>Medical Records
                            <span class="badge bg-secondary ms-1"><?= count($medicalRecords) ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#tab-billing">
                            <i class="bi bi-receipt me-1"></i>Billing
                            <span class="badge bg-secondary ms-1"><?= count($invoices) ?></span>
                        </a>
                    </li>
                </ul>
            </div>
            <div class="card-body p-0">
                <div class="tab-content">

                    <!-- Appointments Tab -->
                    <div class="tab-pane fade show active" id="tab-appointments">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0 align-middle">
                                <thead><tr><th>Ref</th><th>Doctor</th><th>Date</th><th>Type</th><th>Status</th><th></th></tr></thead>
                                <tbody>
                                <?php if (empty($appointments)): ?>
                                    <tr><td colspan="6" class="text-center text-muted py-4">No appointments yet.</td></tr>
                                <?php else: foreach ($appointments as $a): ?>
                                    <tr>
                                        <td><code class="small"><?= e($a['reference_no']) ?></code></td>
                                        <td><small>Dr. <?= e($a['doctor_name']??'—') ?></small></td>
                                        <td><small><?= formatDate($a['appointment_date']) ?> <?= !empty($a['appointment_time']) ? date('h:i A',strtotime($a['appointment_time'])) : '' ?></small></td>
                                        <td><small class="text-capitalize"><?= str_replace('_',' ',$a['type']) ?></small></td>
                                        <td><?= statusBadge($a['status']) ?></td>
                                        <td><a href="<?= url('appointments/'.$a['id']) ?>" class="btn btn-xs btn-outline-primary btn-sm py-0 px-1"><i class="bi bi-eye"></i></a></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Medical Records Tab -->
                    <div class="tab-pane fade" id="tab-records">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0 align-middle">
                                <thead><tr><th>Record #</th><th>Doctor</th><th>Date</th><th>Diagnosis</th><th></th></tr></thead>
                                <tbody>
                                <?php if (empty($medicalRecords)): ?>
                                    <tr><td colspan="5" class="text-center text-muted py-4">No medical records yet.</td></tr>
                                <?php else: foreach ($medicalRecords as $r): ?>
                                    <tr>
                                        <td><code class="small"><?= e($r['record_no']) ?></code></td>
                                        <td><small>Dr. <?= e($r['doctor_name']??'—') ?></small></td>
                                        <td><small><?= formatDate($r['visit_date']) ?></small></td>
                                        <td><small><?= e(truncate($r['diagnosis'],60)) ?></small></td>
                                        <td><a href="<?= url('records/'.$r['id']) ?>" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="bi bi-eye"></i></a></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Billing Tab -->
                    <div class="tab-pane fade" id="tab-billing">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0 align-middle">
                                <thead><tr><th>Invoice #</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th><th></th></tr></thead>
                                <tbody>
                                <?php if (empty($invoices)): ?>
                                    <tr><td colspan="6" class="text-center text-muted py-4">No invoices yet.</td></tr>
                                <?php else: foreach ($invoices as $inv): ?>
                                    <tr>
                                        <td><code class="small"><?= e($inv['invoice_no']) ?></code></td>
                                        <td><small><?= formatMoney($inv['total_amount']) ?></small></td>
                                        <td><small class="text-success"><?= formatMoney($inv['amount_paid']) ?></small></td>
                                        <td><small class="<?= $inv['balance_due']>0?'text-danger':'' ?>"><?= formatMoney($inv['balance_due']) ?></small></td>
                                        <td><?= statusBadge($inv['payment_status']) ?></td>
                                        <td><a href="<?= url('billing/'.$inv['id']) ?>" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="bi bi-eye"></i></a></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div><!-- /tab-content -->
            </div>
        </div>
    </div><!-- /col-lg-8 -->

</div><!-- /row -->
