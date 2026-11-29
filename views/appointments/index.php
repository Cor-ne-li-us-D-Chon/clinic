<?php /** @var array $paginator */ /** @var array $filters */ /** @var array $doctors */ ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0"><i class="bi bi-calendar-check me-2 text-primary"></i>Appointments
        <span class="badge bg-secondary ms-1"><?= number_format($paginator['total']) ?></span>
    </h4>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= url('appointments/calendar') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-calendar3 me-1"></i>Calendar
        </a>
        <a href="<?= url('appointments/queue') ?>" class="btn btn-outline-info btn-sm">
            <i class="bi bi-list-ol me-1"></i>Today's Queue
        </a>
        <a href="<?= url('appointments/create') ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-calendar-plus me-1"></i>Book Appointment
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Patient, doctor, ref…"
                           value="<?= e($filters['search']) ?>">
                </div>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <?php foreach (['pending','approved','completed','cancelled','rejected','no_show'] as $s): ?>
                    <option value="<?= $s ?>" <?= $filters['status']===$s?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (!hasRole('doctor')): ?>
            <div class="col-md-2">
                <select name="doctor_id" class="form-select form-select-sm">
                    <option value="">All Doctors</option>
                    <?php foreach ($doctors as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= $filters['doctor_id']==$d['id']?'selected':'' ?>><?= e($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-md-2">
                <input type="date" name="date_from" class="form-control form-control-sm"
                       value="<?= e($filters['date_from']) ?>" placeholder="From">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_to" class="form-control form-control-sm"
                       value="<?= e($filters['date_to']) ?>" placeholder="To">
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-funnel"></i></button>
                <a href="<?= url('appointments') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Date & Time</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($paginator['data'])): ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">
                        <i class="bi bi-calendar-x fs-2 d-block mb-2 opacity-50"></i>No appointments found.
                    </td></tr>
                <?php else: foreach ($paginator['data'] as $a): ?>
                    <tr>
                        <td><code class="text-primary small"><?= e($a['reference_no']) ?></code></td>
                        <td>
                            <a href="<?= url('patients/'.$a['patient_id']) ?>" class="fw-semibold text-dark text-decoration-none">
                                <?= e($a['patient_name']??'—') ?>
                            </a>
                            <div><small class="text-muted"><?= e($a['patient_phone']??'') ?></small></div>
                        </td>
                        <td>
                            <div>Dr. <?= e($a['doctor_name']??'—') ?></div>
                            <small class="text-muted"><?= e($a['department_name']??'') ?></small>
                        </td>
                        <td>
                            <div><?= formatDate($a['appointment_date']) ?></div>
                            <small class="text-muted"><?= !empty($a['appointment_time']) ? date('h:i A',strtotime($a['appointment_time'])) : '' ?></small>
                        </td>
                        <td><span class="badge bg-light text-dark border" style="font-size:10px;"><?= ucfirst(str_replace('_',' ',$a['type'])) ?></span></td>
                        <td><?= statusBadge($a['status']) ?></td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= url('appointments/'.$a['id']) ?>" class="btn btn-outline-info" title="View"><i class="bi bi-eye"></i></a>
                                <?php if (in_array($a['status'],['pending','approved'])): ?>
                                <a href="<?= url('appointments/'.$a['id'].'/edit') ?>" class="btn btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                <?php endif; ?>
                                <?php if (hasRole('admin','receptionist')): ?>
                                <button class="btn btn-outline-danger"
                                        title="Delete"
                                        onclick="if(confirm('Delete appointment <?= e(addslashes($a['reference_no'])) ?>? This cannot be undone.')) document.getElementById('del-appt-<?= $a['id'] ?>').submit();">
                                    <i class="bi bi-trash"></i>
                                </button>
                                <form id="del-appt-<?= $a['id'] ?>"
                                      action="<?= url('appointments/'.$a['id']) ?>"
                                      method="POST" class="d-none">
                                    <?= csrfField() ?>
                                    <?= method('DELETE') ?>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if (($paginator['last_page']??1) > 1): ?>
    <div class="card-footer"><?= paginationLinks($paginator) ?></div>
    <?php endif; ?>
</div>
