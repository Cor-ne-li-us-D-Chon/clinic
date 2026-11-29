<?php /** @var array $doctors */ /** @var array $departments */ /** @var array|null $prePatient */ /** @var array|null $preDoctor */ ?>

<div class="row justify-content-center">
<div class="col-lg-8">
<div class="card">
    <div class="card-header fw-semibold"><i class="bi bi-calendar-plus me-2 text-primary"></i>Book Appointment</div>
    <div class="card-body">
        <form method="POST" action="<?= url('appointments/store') ?>" novalidate>
            <?= csrfField() ?>

            <!-- Patient Search -->
            <div class="mb-3">
                <label class="form-label">Patient <span class="text-danger">*</span></label>
                <div class="position-relative">
                    <div class="input-group">
                        <input type="text" id="patient-search" class="form-control <?= hasError('patient_id') ?>"
                               placeholder="Search patient by name or phone…"
                               autocomplete="off"
                               value="<?= $prePatient ? e($prePatient['name'].' — '.$prePatient['patient_id']) : '' ?>">
                        <button type="button" class="btn btn-outline-secondary" id="clear-patient"><i class="bi bi-x-lg"></i></button>
                    </div>
                    <div id="patient-results" class="list-group shadow" style="position:absolute;z-index:1050;width:100%;display:none;"></div>
                </div>
                <input type="hidden" name="patient_id" id="patient_id" value="<?= $prePatient ? $prePatient['id'] : old('patient_id','') ?>">
                <div id="patient-badge" class="mt-1 small text-success" style="display:<?= ($prePatient || old('patient_id')) ? 'block' : 'none' ?>">
                    <i class="bi bi-check-circle-fill"></i> <span id="patient-badge-text"><?= $prePatient ? e($prePatient['name']) : '' ?></span>
                </div>
                <?= validationError('patient_id') ?>
            </div>

            <div class="row g-3">
                <!-- Doctor -->
                <div class="col-md-6">
                    <label class="form-label">Doctor <span class="text-danger">*</span></label>
                    <select name="doctor_id" id="doctor_id" class="form-select <?= hasError('doctor_id') ?>" required>
                        <option value="">Select Doctor…</option>
                        <?php foreach ($doctors as $d): ?>
                        <option value="<?= $d['id'] ?>"
                                data-fee="<?= $d['consultation_fee'] ?>"
                                <?= (old('doctor_id') == $d['id'] || ($preDoctor && $preDoctor['id'] == $d['id'])) ? 'selected' : '' ?>>
                            Dr. <?= e($d['name']) ?> — <?= e($d['specialization']??'') ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?= validationError('doctor_id') ?>
                </div>

                <!-- Department -->
                <div class="col-md-6">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-select">
                        <option value="">Select…</option>
                        <?php foreach ($departments as $dep): ?>
                        <option value="<?= $dep['id'] ?>" <?= old('department_id')==$dep['id']?'selected':'' ?>><?= e($dep['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Date -->
                <div class="col-md-4">
                    <label class="form-label">Date <span class="text-danger">*</span></label>
                    <input type="date" name="appointment_date" id="appt_date"
                           class="form-control <?= hasError('appointment_date') ?>"
                           value="<?= old('appointment_date', date('Y-m-d')) ?>"
                           min="<?= date('Y-m-d') ?>" required>
                    <?= validationError('appointment_date') ?>
                </div>

                <!-- Time -->
                <div class="col-md-4">
                    <label class="form-label">Time <span class="text-danger">*</span></label>
                    <input type="time" name="appointment_time" id="appt_time"
                           class="form-control <?= hasError('appointment_time') ?>"
                           value="<?= old('appointment_time', date('H:i')) ?>" required>
                    <?= validationError('appointment_time') ?>
                </div>

                <!-- Duration -->
                <div class="col-md-4">
                    <label class="form-label">Duration</label>
                    <select name="duration_minutes" class="form-select">
                        <?php foreach ([15,20,30,45,60] as $m): ?>
                        <option value="<?= $m ?>" <?= old('duration_minutes',30)==$m?'selected':'' ?>><?= $m ?> min</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Type -->
                <div class="col-md-6">
                    <label class="form-label">Appointment Type <span class="text-danger">*</span></label>
                    <select name="type" class="form-select <?= hasError('type') ?>" required>
                        <?php foreach (['consultation'=>'Consultation','follow_up'=>'Follow-Up','emergency'=>'Emergency','routine_checkup'=>'Routine Checkup','specialist'=>'Specialist'] as $v => $l): ?>
                        <option value="<?= $v ?>" <?= old('type','consultation')===$v?'selected':'' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= validationError('type') ?>
                </div>

                <!-- Fee display -->
                <div class="col-md-6">
                    <label class="form-label">Consultation Fee</label>
                    <div class="form-control bg-light" id="fee-display">—</div>
                </div>

                <!-- Reason -->
                <div class="col-12">
                    <label class="form-label">Reason for Visit</label>
                    <textarea name="reason" class="form-control" rows="2"><?= old('reason') ?></textarea>
                </div>

                <!-- Notes -->
                <div class="col-12">
                    <label class="form-label">Additional Notes</label>
                    <textarea name="notes" class="form-control" rows="2"><?= old('notes') ?></textarea>
                </div>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-calendar-check me-1"></i>Book Appointment</button>
                <a href="<?= url('appointments') ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<script>
// Patient search
const searchInput    = document.getElementById('patient-search');
const patientIdInput = document.getElementById('patient_id');
const resultsDiv     = document.getElementById('patient-results');
const patientBadge   = document.getElementById('patient-badge');
const patientBadgeTxt= document.getElementById('patient-badge-text');
let searchTimer;

function selectPatient(id, label) {
    patientIdInput.value  = id;
    searchInput.value     = label;
    patientBadgeTxt.textContent = label;
    patientBadge.style.display  = 'block';
    resultsDiv.style.display    = 'none';
}

searchInput.addEventListener('input', function () {
    // Clear selection when user types again
    patientIdInput.value = '';
    patientBadge.style.display = 'none';

    clearTimeout(searchTimer);
    const q = this.value.trim();
    if (q.length < 2) { resultsDiv.style.display = 'none'; return; }

    searchTimer = setTimeout(async () => {
        try {
            const res  = await fetch(`${APP.baseUrl}/patients/search?q=${encodeURIComponent(q)}`);
            const data = await res.json();
            resultsDiv.innerHTML = '';
            if (!data.length) {
                resultsDiv.innerHTML = '<div class="list-group-item text-muted">No patients found.</div>';
            } else {
                data.forEach(p => {
                    const a = document.createElement('a');
                    a.href = '#';
                    a.className = 'list-group-item list-group-item-action py-2';
                    a.innerHTML = `<strong>${p.name}</strong> <small class="text-muted ms-2">${p.patient_id} &middot; ${p.phone}</small>`;
                    a.addEventListener('mousedown', e => {
                        e.preventDefault();
                        selectPatient(p.id, `${p.name} — ${p.patient_id}`);
                    });
                    resultsDiv.appendChild(a);
                });
            }
            resultsDiv.style.display = 'block';
        } catch (err) {
            resultsDiv.style.display = 'none';
        }
    }, 300);
});

document.getElementById('clear-patient').addEventListener('click', () => {
    searchInput.value          = '';
    patientIdInput.value       = '';
    patientBadge.style.display = 'none';
    resultsDiv.style.display   = 'none';
    searchInput.focus();
});

document.addEventListener('click', e => {
    if (!e.target.closest('#patient-search') && !e.target.closest('#patient-results')) {
        resultsDiv.style.display = 'none';
    }
});

// Doctor fee display
const doctorSelect = document.getElementById('doctor_id');
const feeDisplay   = document.getElementById('fee-display');
function updateFee() {
    const opt = doctorSelect.options[doctorSelect.selectedIndex];
    const fee = opt ? opt.dataset.fee : null;
    feeDisplay.textContent = fee ? `RWF ${parseInt(fee).toLocaleString()}` : '—';
}
doctorSelect.addEventListener('change', () => { updateFee(); loadSlots(); });
updateFee();


</script>
