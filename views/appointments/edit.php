<?php /** @var array $appointment */ /** @var array $doctors */ /** @var array $departments */ ?>

<div class="row justify-content-center">
<div class="col-lg-8">
<div class="card">
    <div class="card-header fw-semibold"><i class="bi bi-pencil me-2 text-primary"></i>Edit Appointment — <?= e($appointment['reference_no']) ?></div>
    <div class="card-body">
        <form method="POST" action="<?= url('appointments/'.$appointment['id'].'/update') ?>" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="patient_id" value="<?= $appointment['patient_id'] ?>">

            <div class="mb-3">
                <label class="form-label">Patient</label>
                <div class="form-control bg-light"><?= e($appointment['patient_name']??'—') ?> (<?= e($appointment['patient_code']??'') ?>)</div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Doctor <span class="text-danger">*</span></label>
                    <select name="doctor_id" id="doctor_id" class="form-select" required>
                        <?php foreach ($doctors as $d): ?>
                        <option value="<?= $d['id'] ?>" data-fee="<?= $d['consultation_fee'] ?>"
                                <?= $appointment['doctor_id']==$d['id']?'selected':'' ?>>
                            Dr. <?= e($d['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-select">
                        <option value="">None</option>
                        <?php foreach ($departments as $dep): ?>
                        <option value="<?= $dep['id'] ?>" <?= $appointment['department_id']==$dep['id']?'selected':'' ?>><?= e($dep['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Date <span class="text-danger">*</span></label>
                    <input type="date" name="appointment_date" id="appt_date" class="form-control"
                           value="<?= e($appointment['appointment_date']) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Time <span class="text-danger">*</span></label>
                    <input type="time" name="appointment_time" id="appt_time"
                           class="form-control"
                           value="<?= date('H:i', strtotime($appointment['appointment_time'])) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Duration</label>
                    <select name="duration_minutes" class="form-select">
                        <?php foreach ([15,20,30,45,60] as $m): ?>
                        <option value="<?= $m ?>" <?= $appointment['duration_minutes']==$m?'selected':'' ?>><?= $m ?> min</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Type <span class="text-danger">*</span></label>
                    <select name="type" class="form-select" required>
                        <?php foreach (['consultation'=>'Consultation','follow_up'=>'Follow-Up','emergency'=>'Emergency','routine_checkup'=>'Routine Checkup','specialist'=>'Specialist'] as $v => $l): ?>
                        <option value="<?= $v ?>" <?= $appointment['type']===$v?'selected':'' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Reason</label>
                    <textarea name="reason" class="form-control" rows="2"><?= e($appointment['reason']??'') ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="2"><?= e($appointment['notes']??'') ?></textarea>
                </div>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Update</button>
                <a href="<?= url('appointments/'.$appointment['id']) ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<script>
const doctorSelect = document.getElementById('doctor_id');
const dateInput    = document.getElementById('appt_date');
</script>
