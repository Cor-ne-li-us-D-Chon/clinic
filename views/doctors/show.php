<?php /** @var array $doctor */ /** @var array $schedule */ /** @var int $apptCount */ ?>

<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
    <div class="d-flex align-items-center gap-3">
        <img src="<?= avatarUrl($doctor['photo']??null, $doctor['name']) ?>"
             class="rounded-circle" style="width:64px;height:64px;object-fit:cover;">
        <div>
            <h4 class="mb-0 fw-bold"><?= e($doctor['name']) ?></h4>
            <div class="text-primary"><?= e($doctor['specialization']??'') ?></div>
            <div class="text-muted small"><?= e($doctor['department_name']??'') ?> &middot; <code><?= e($doctor['doctor_id']) ?></code></div>
        </div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= url('appointments/create?doctor_id='.$doctor['id']) ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-calendar-plus me-1"></i>Book Appointment
        </a>
        <?php if (hasRole('admin','receptionist')): ?>
        <a href="<?= url('doctors/'.$doctor['id'].'/schedule') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-calendar3 me-1"></i>Schedule
        </a>
        <a href="<?= url('doctors/'.$doctor['id'].'/edit') ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil me-1"></i>Edit
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-info-circle me-2 text-primary"></i>Details</div>
            <div class="card-body" style="font-size:13px;">
                <dl class="row mb-0">
                    <?php $rows = [
                        ['Phone',       $doctor['phone']??null],
                        ['Email',       $doctor['email']??null],
                        ['Gender',      $doctor['gender']??null],
                        ['DOB',         $doctor['date_of_birth'] ? formatDate($doctor['date_of_birth']) : null],
                        ['Experience',  ($doctor['experience_years']??0).' years'],
                        ['Qualification',$doctor['qualification']??null],
                        ['Fee',         formatMoney($doctor['consultation_fee']??0)],
                        ['Status',      null],
                        ['Appointments',$apptCount.' total'],
                    ]; ?>
                    <?php foreach ($rows as [$label, $val]): if ($val === null && $label !== 'Status') continue; ?>
                    <dt class="col-5 text-muted fw-normal"><?= $label ?></dt>
                    <dd class="col-7 mb-1">
                        <?php if ($label === 'Status'): ?>
                            <?= statusBadge($doctor['status']) ?>
                        <?php else: ?>
                            <?= e($val) ?>
                        <?php endif; ?>
                    </dd>
                    <?php endforeach; ?>
                </dl>
                <?php if ($doctor['bio']): ?>
                <hr><p class="mb-0 text-muted"><?= e($doctor['bio']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header fw-semibold"><i class="bi bi-calendar3 me-2 text-info"></i>Weekly Schedule</div>
            <div class="card-body p-0">
                <?php
                $days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
                $schedMap = [];
                foreach ($schedule as $s) $schedMap[$s['day_of_week']] = $s;
                ?>
                <table class="table table-sm mb-0">
                    <thead><tr><th>Day</th><th>Start</th><th>End</th><th>Slot</th><th>Max Patients</th><th>Available</th></tr></thead>
                    <tbody>
                    <?php for ($d = 0; $d <= 6; $d++): $s = $schedMap[$d] ?? null; ?>
                        <tr class="<?= !$s || !$s['is_available'] ? 'text-muted' : '' ?>">
                            <td><?= $days[$d] ?></td>
                            <td><?= $s ? date('h:i A', strtotime($s['start_time'])) : '—' ?></td>
                            <td><?= $s ? date('h:i A', strtotime($s['end_time'])) : '—' ?></td>
                            <td><?= $s ? $s['slot_minutes'].'min' : '—' ?></td>
                            <td><?= $s ? $s['max_patients'] : '—' ?></td>
                            <td>
                                <?php if ($s): ?>
                                <span class="badge bg-<?= $s['is_available'] ? 'success' : 'secondary' ?>">
                                    <?= $s['is_available'] ? 'Yes' : 'No' ?>
                                </span>
                                <?php else: ?>
                                <span class="badge bg-light text-muted">Off</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endfor; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
