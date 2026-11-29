<div class="d-flex align-items-center gap-2 mb-4 flex-wrap">
    <a href="<?= BASE_URL ?>/portal/records" class="btn-portal-outline" style="padding:.35rem .75rem;font-size:12.5px;">
        <i class="bi bi-arrow-left"></i>
    </a>
    <h4 style="font-weight:800;color:var(--portal-text);margin:0;">
        Record — <code style="font-size:1rem;color:var(--portal-primary);background:var(--portal-primary-light);padding:2px 8px;border-radius:6px;"><?= e($record['record_no']) ?></code>
    </h4>
    <button onclick="window.print()" class="ms-auto btn-portal-outline" style="font-size:12px;padding:.3rem .8rem;">
        <i class="bi bi-printer"></i> Print
    </button>
</div>

<div class="row g-3">
    <div class="col-lg-8">

        <!-- Doctor & Visit info -->
        <div class="portal-card mb-3">
            <div class="portal-card-header"><span><i class="bi bi-person-badge me-2" style="color:var(--portal-primary);"></i>Visit Information</span></div>
            <div class="portal-card-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div style="font-size:11px;color:var(--portal-text-muted);text-transform:uppercase;font-weight:700;letter-spacing:.05em;">Doctor</div>
                        <div style="font-weight:700;">Dr. <?= e($record['doctor_name']) ?></div>
                        <div style="font-size:12px;color:var(--portal-text-muted);"><?= e($record['specialization'] ?? '') ?></div>
                    </div>
                    <div class="col-sm-3">
                        <div style="font-size:11px;color:var(--portal-text-muted);text-transform:uppercase;font-weight:700;letter-spacing:.05em;">Visit Date</div>
                        <div style="font-weight:700;"><?= formatDate($record['visit_date']) ?></div>
                    </div>
                    <div class="col-sm-3">
                        <div style="font-size:11px;color:var(--portal-text-muted);text-transform:uppercase;font-weight:700;letter-spacing:.05em;">Department</div>
                        <div><?= e($record['department_name'] ?? '—') ?></div>
                    </div>
                    <?php if ($record['appt_reference']): ?>
                    <div class="col-sm-6">
                        <div style="font-size:11px;color:var(--portal-text-muted);text-transform:uppercase;font-weight:700;letter-spacing:.05em;">Appointment</div>
                        <code style="font-size:12px;color:var(--portal-primary);background:var(--portal-primary-light);padding:2px 6px;border-radius:4px;"><?= e($record['appt_reference']) ?></code>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Clinical details -->
        <div class="portal-card mb-3">
            <div class="portal-card-header"><span><i class="bi bi-clipboard2-pulse me-2" style="color:var(--portal-primary);"></i>Clinical Details</span></div>
            <div class="portal-card-body" style="font-size:13.5px;">
                <div class="row g-3">
                    <?php $fields = [
                        ['Chief Complaint','chief_complaint'],['Symptoms','symptoms'],
                        ['Diagnosis','diagnosis'],['Diagnosis Code','diagnosis_code'],
                        ['Treatment','treatment'],['Clinical Notes','clinical_notes'],
                    ]; ?>
                    <?php foreach ($fields as [$label, $col]): if (empty($record[$col])) continue; ?>
                    <div class="col-12">
                        <div style="font-size:11px;color:var(--portal-text-muted);text-transform:uppercase;font-weight:700;letter-spacing:.05em;margin-bottom:3px;"><?= $label ?></div>
                        <div style="background:#f8fbff;border-left:3px solid var(--portal-primary);border-radius:0 8px 8px 0;padding:.65rem .9rem;">
                            <?= e($record[$col]) ?>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <?php if ($record['follow_up_date']): ?>
                    <div class="col-sm-6">
                        <div style="font-size:11px;color:var(--portal-text-muted);text-transform:uppercase;font-weight:700;letter-spacing:.05em;">Follow-up Date</div>
                        <div style="font-weight:700;color:var(--portal-primary);"><?= formatDate($record['follow_up_date']) ?></div>
                        <?php if ($record['follow_up_notes']): ?>
                        <div style="font-size:12px;color:var(--portal-text-muted);"><?= e($record['follow_up_notes']) ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Prescriptions -->
        <?php if (!empty($prescriptions)): ?>
        <div class="portal-card">
            <div class="portal-card-header"><span><i class="bi bi-capsule me-2" style="color:var(--portal-primary);"></i>Prescriptions</span></div>
            <div class="portal-card-body p-0">
                <div class="table-responsive">
                    <table class="table portal-table mb-0">
                        <thead>
                            <tr><th>Medicine</th><th>Form</th><th>Dosage</th><th>Qty</th><th>Instructions</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($prescriptions as $p): ?>
                        <tr>
                            <td style="font-weight:600;"><?= e($p['medicine_name']) ?></td>
                            <td style="font-size:12px;color:var(--portal-text-muted);"><?= e($p['dosage_form'] ?? '') ?> <?= e($p['strength'] ?? '') ?></td>
                            <td><?= e($p['dosage']) ?></td>
                            <td><?= (int)$p['quantity'] ?></td>
                            <td style="font-size:12px;"><?= e($p['instructions'] ?? '—') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Vital signs sidebar -->
    <?php
    $vitals = [];
    if (!empty($record['vital_signs'])) {
        $vitals = is_array($record['vital_signs']) ? $record['vital_signs'] : json_decode($record['vital_signs'], true);
    }
    ?>
    <?php if (!empty($vitals)): ?>
    <div class="col-lg-4">
        <div class="portal-card">
            <div class="portal-card-header"><span><i class="bi bi-activity me-2" style="color:var(--portal-danger);"></i>Vital Signs</span></div>
            <div class="portal-card-body">
                <div class="d-flex flex-column gap-2">
                    <?php $vitalMap = ['bp'=>['Blood Pressure','bi-heart-pulse','#ef4444'],'temp'=>['Temperature °C','bi-thermometer-half','#f59e0b'],'pulse'=>['Pulse (bpm)','bi-broadcast','#0ea5e9'],'weight'=>['Weight (kg)','bi-arrow-down-square','#10b981'],'height'=>['Height (cm)','bi-arrows-vertical','#6366f1']]; ?>
                    <?php foreach ($vitalMap as $key => [$label, $icon, $color]): if (!isset($vitals[$key])) continue; ?>
                    <div style="display:flex;align-items:center;gap:.75rem;padding:.6rem .8rem;background:#f8fbff;border-radius:8px;">
                        <div style="width:32px;height:32px;border-radius:8px;background:<?= $color ?>1a;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi <?= $icon ?>" style="color:<?= $color ?>;font-size:.9rem;"></i>
                        </div>
                        <div>
                            <div style="font-size:10.5px;color:var(--portal-text-muted);font-weight:600;"><?= $label ?></div>
                            <div style="font-weight:700;font-size:14px;color:var(--portal-text);"><?= e($vitals[$key]) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
