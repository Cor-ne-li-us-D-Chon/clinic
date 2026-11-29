<?php
/** Medical record form partial */
$isEdit = isset($record);
$old    = fn(string $k, $def='') => $isEdit ? ($record[$k] ?? $def) : old($k, $def);
$vitals = [];
if ($isEdit && !empty($record['vital_signs'])) {
    $vitals = json_decode($record['vital_signs'], true) ?? [];
}
?>
<form method="POST"
      action="<?= $isEdit ? url('records/'.$record['id'].'/update') : url('records/store') ?>"
      novalidate>
    <?= csrfField() ?>
    <?php if (!empty($apptId)): ?>
    <input type="hidden" name="appointment_id" value="<?= (int)$apptId ?>">
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-8">

            <!-- Patient & Doctor -->
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-person me-2 text-primary"></i>Patient & Doctor</div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php if ($isEdit): ?>
                        <div class="col-md-6">
                            <label class="form-label">Patient</label>
                            <div class="form-control bg-light"><?= e($record['patient_name']??'—') ?></div>
                            <input type="hidden" name="patient_id" value="<?= $record['patient_id'] ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Doctor</label>
                            <div class="form-control bg-light">Dr. <?= e($record['doctor_name']??'—') ?></div>
                            <input type="hidden" name="doctor_id" value="<?= $record['doctor_id'] ?>">
                        </div>
                        <?php else: ?>
                        <div class="col-md-6">
                            <label class="form-label">Patient <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" id="patient-search" class="form-control"
                                       placeholder="Search patient…"
                                       value="<?= $prePatient ? e($prePatient['name'].' — '.$prePatient['patient_id']) : '' ?>">
                                <button type="button" class="btn btn-outline-secondary" id="clear-patient"><i class="bi bi-x-lg"></i></button>
                            </div>
                            <input type="hidden" name="patient_id" id="patient_id" value="<?= $prePatient ? $prePatient['id'] : '' ?>">
                            <div id="patient-results" class="list-group mt-1 shadow-sm" style="position:absolute;z-index:1000;display:none;"></div>
                            <?= validationError('patient_id') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Doctor <span class="text-danger">*</span></label>
                            <select name="doctor_id" class="form-select <?= hasError('doctor_id') ?>" required>
                                <option value="">Select…</option>
                                <?php foreach ($doctors as $d): ?>
                                <option value="<?= $d['id'] ?>"
                                        <?= ($preDoctor && $preDoctor['id']==$d['id']) ? 'selected' : '' ?>>
                                    Dr. <?= e($d['name']) ?> — <?= e($d['specialization']??'') ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?= validationError('doctor_id') ?>
                        </div>
                        <?php endif; ?>
                        <div class="col-md-4">
                            <label class="form-label">Visit Date <span class="text-danger">*</span></label>
                            <input type="date" name="visit_date" class="form-control <?= hasError('visit_date') ?>"
                                   value="<?= e($old('visit_date', date('Y-m-d'))) ?>" required>
                            <?= validationError('visit_date') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Follow-Up Date</label>
                            <input type="date" name="follow_up_date" class="form-control"
                                   value="<?= e($old('follow_up_date')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">ICD-10 Code</label>
                            <input type="text" name="diagnosis_code" class="form-control"
                                   value="<?= e($old('diagnosis_code')) ?>" placeholder="e.g. J06.9">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Clinical Info -->
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-clipboard2-pulse me-2 text-danger"></i>Clinical Information</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Chief Complaint</label>
                            <input type="text" name="chief_complaint" class="form-control"
                                   value="<?= e($old('chief_complaint')) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Symptoms</label>
                            <textarea name="symptoms" class="form-control" rows="2"><?= e($old('symptoms')) ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Diagnosis <span class="text-danger">*</span></label>
                            <textarea name="diagnosis" class="form-control <?= hasError('diagnosis') ?>" rows="2" required><?= e($old('diagnosis')) ?></textarea>
                            <?= validationError('diagnosis') ?>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Treatment Plan</label>
                            <textarea name="treatment" class="form-control" rows="3"><?= e($old('treatment')) ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Clinical Notes</label>
                            <textarea name="clinical_notes" class="form-control" rows="3"><?= e($old('clinical_notes')) ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Follow-Up Notes</label>
                            <textarea name="follow_up_notes" class="form-control" rows="2"><?= e($old('follow_up_notes')) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

        </div><!-- /col-lg-8 -->

        <div class="col-lg-4">

            <!-- Vital Signs -->
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-activity me-2 text-success"></i>Vital Signs</div>
                <div class="card-body">
                    <?php $vitalFields = [
                        'bp'     => ['Blood Pressure', 'e.g. 120/80'],
                        'temp'   => ['Temperature (°C)', 'e.g. 36.5'],
                        'pulse'  => ['Pulse (bpm)', 'e.g. 72'],
                        'weight' => ['Weight (kg)', 'e.g. 70'],
                        'height' => ['Height (cm)', 'e.g. 170'],
                        'spo2'   => ['SpO2 (%)', 'e.g. 98'],
                    ]; ?>
                    <?php foreach ($vitalFields as $key => [$label, $placeholder]): ?>
                    <div class="mb-2">
                        <label class="form-label small mb-1"><?= $label ?></label>
                        <input type="text" name="vitals[<?= $key ?>]" class="form-control form-control-sm"
                               placeholder="<?= $placeholder ?>"
                               value="<?= e($vitals[$key] ?? '') ?>">
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Options -->
            <div class="card mb-3">
                <div class="card-header fw-semibold">Options</div>
                <div class="card-body">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_confidential" value="1"
                               id="is_confidential" <?= $old('is_confidential') ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_confidential">Mark as Confidential</label>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="card">
                <div class="card-body d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Update Record' : 'Save Record' ?>
                    </button>
                    <a href="<?= $isEdit ? url('records/'.$record['id']) : url('records') ?>"
                       class="btn btn-outline-secondary">Cancel</a>
                </div>
            </div>

        </div><!-- /col-lg-4 -->
    </div>
</form>

<?php if (!$isEdit): ?>
<script>
const searchInput    = document.getElementById('patient-search');
const patientIdInput = document.getElementById('patient_id');
const resultsDiv     = document.getElementById('patient-results');
let timer;
searchInput.addEventListener('input', function() {
    clearTimeout(timer);
    const q = this.value.trim();
    if (q.length < 2) { resultsDiv.style.display = 'none'; return; }
    timer = setTimeout(async () => {
        const res  = await fetch(`${APP.baseUrl}/patients/search?q=${encodeURIComponent(q)}`);
        const data = await res.json();
        resultsDiv.innerHTML = '';
        data.forEach(p => {
            const a = document.createElement('a');
            a.href = '#'; a.className = 'list-group-item list-group-item-action';
            a.innerHTML = `<strong>${p.name}</strong> <small class="text-muted">${p.patient_id}</small>`;
            a.addEventListener('click', e => {
                e.preventDefault();
                searchInput.value = `${p.name} — ${p.patient_id}`;
                patientIdInput.value = p.id;
                resultsDiv.style.display = 'none';
            });
            resultsDiv.appendChild(a);
        });
        resultsDiv.style.display = data.length ? 'block' : 'none';
    }, 300);
});
document.getElementById('clear-patient').addEventListener('click', () => {
    searchInput.value = ''; patientIdInput.value = ''; resultsDiv.style.display = 'none';
});
document.addEventListener('click', e => {
    if (!e.target.closest('#patient-search')) resultsDiv.style.display = 'none';
});
</script>
<?php endif; ?>
