<?php
$hour      = (int)date('H');
$greeting  = $hour < 12 ? 'Good Morning' : ($hour < 17 ? 'Good Afternoon' : 'Good Evening');
$firstName = explode(' ', trim($account['name'] ?? 'Patient'))[0];
?>

<!-- Greeting -->
<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2 portal-fade-in">
    <div>
        <h4 style="font-size:1.4rem;font-weight:800;color:var(--portal-text);letter-spacing:-.02em;margin-bottom:.2rem;">
            <?= e($greeting) ?>, <?= e($firstName) ?>! 👋
        </h4>
        <p style="color:var(--portal-text-muted);font-size:13px;margin:0;">
            <i class="bi bi-calendar3 me-1"></i><?= date('l, d F Y') ?> &middot;
            <span style="color:var(--portal-primary);font-weight:600;"><?= e($account['patient_code'] ?? '') ?></span>
        </p>
    </div>
    <a href="<?= BASE_URL ?>/portal/appointments/book" class="btn-portal">
        <i class="bi bi-calendar-plus"></i> Book Appointment
    </a>
</div>

<!-- Announcements -->
<?php if (!empty($announcements)): ?>
<div class="mb-4 portal-fade-in">
    <?php foreach ($announcements as $ann): ?>
    <div class="portal-announcement <?= e($ann['type']) ?>">
        <i class="bi bi-megaphone-fill flex-shrink-0" style="margin-top:2px;"></i>
        <div>
            <strong><?= e($ann['title']) ?></strong><br>
            <span style="font-size:12.5px;"><?= e($ann['body']) ?></span>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Stat cards -->
<div class="row g-3 mb-4">
    <?php
    $statCards = [
        ['icon'=>'bi-calendar-check','color'=>'primary','value'=>$stats['upcoming_count']??0,'label'=>'Upcoming','sub'=>'scheduled'],
        ['icon'=>'bi-check2-circle', 'color'=>'success','value'=>$stats['completed']??0,      'label'=>'Completed','sub'=>'visits'],
        ['icon'=>'bi-calendar-x',    'color'=>'secondary','value'=>$stats['cancelled']??0,    'label'=>'Cancelled','sub'=>'appointments'],
        ['icon'=>'bi-calendar2-heart','color'=>'warning','value'=>$stats['total_appointments']??0,'label'=>'Total','sub'=>'all time'],
    ];
    ?>
    <?php foreach ($statCards as $i => $sc): ?>
    <div class="col-6 col-md-3">
        <div class="portal-stat portal-stat-<?= $sc['color'] ?> portal-fade-in portal-fade-in-<?= $i+1 ?>">
            <div class="portal-stat-icon portal-stat-icon-<?= $sc['color'] ?>">
                <i class="bi <?= $sc['icon'] ?>"></i>
            </div>
            <div>
                <div class="portal-stat-value"><?= number_format((int)$sc['value']) ?></div>
                <div class="portal-stat-label"><?= $sc['label'] ?></div>
                <div class="portal-stat-sub"><?= $sc['sub'] ?></div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">

    <!-- Upcoming appointments -->
    <div class="col-lg-7">
        <div class="portal-card h-100 portal-fade-in">
            <div class="portal-card-header">
                <span><i class="bi bi-calendar-event me-2" style="color:var(--portal-primary);"></i>Upcoming Appointments</span>
                <a href="<?= BASE_URL ?>/portal/appointments?status=pending" class="btn-portal-outline" style="font-size:11.5px;padding:.28rem .75rem;">View All</a>
            </div>
            <div class="portal-card-body p-0">
                <?php if (empty($upcoming)): ?>
                <div class="portal-empty">
                    <div class="portal-empty-icon"><i class="bi bi-calendar2-x"></i></div>
                    <h6>No upcoming appointments</h6>
                    <p>Book your next appointment to get started.</p>
                    <a href="<?= BASE_URL ?>/portal/appointments/book" class="btn-portal mt-3" style="display:inline-flex;">
                        <i class="bi bi-calendar-plus"></i> Book Now
                    </a>
                </div>
                <?php else: ?>
                <div class="p-3 d-flex flex-column gap-2">
                    <?php foreach ($upcoming as $a): ?>
                    <a href="<?= BASE_URL ?>/portal/appointments/<?= $a['id'] ?>" class="appt-card text-decoration-none">
                        <div class="appt-card-date">
                            <div class="appt-card-day"><?= date('d', strtotime($a['appointment_date'])) ?></div>
                            <div class="appt-card-month"><?= date('M', strtotime($a['appointment_date'])) ?></div>
                        </div>
                        <div class="flex-fill">
                            <div class="appt-card-doctor">Dr. <?= e($a['doctor_name']) ?></div>
                            <div class="appt-card-dept"><?= e($a['department_name'] ?? $a['specialization'] ?? '') ?></div>
                            <div class="appt-card-time">
                                <i class="bi bi-clock me-1"></i><?= date('h:i A', strtotime($a['appointment_time'])) ?>
                                &bull; <?= ucfirst(str_replace('_',' ',$a['type'])) ?>
                            </div>
                        </div>
                        <?php
                        $badgeMap = ['pending'=>'portal-badge-pending','approved'=>'portal-badge-approved'];
                        $bc = $badgeMap[$a['status']] ?? 'portal-badge-pending';
                        ?>
                        <span class="portal-badge <?= $bc ?>"><?= ucfirst($a['status']) ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Assigned doctors + recent records -->
    <div class="col-lg-5 d-flex flex-column gap-3">

        <!-- My doctors -->
        <?php if (!empty($doctors)): ?>
        <div class="portal-card portal-fade-in">
            <div class="portal-card-header">
                <span><i class="bi bi-person-badge me-2" style="color:var(--portal-primary);"></i>My Doctors</span>
            </div>
            <div class="portal-card-body">
                <div class="row g-2">
                    <?php foreach ($doctors as $d): ?>
                    <div class="col-12">
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?= avatarUrl($d['photo'], $d['name']) ?>"
                                 style="width:42px;height:42px;border-radius:50%;object-fit:cover;flex-shrink:0;border:2px solid var(--portal-border);">
                            <div class="overflow-hidden">
                                <div style="font-weight:700;font-size:13px;color:var(--portal-text);">Dr. <?= e($d['name']) ?></div>
                                <div style="font-size:11.5px;color:var(--portal-text-muted);"><?= e($d['specialization'] ?? '') ?></div>
                                <div style="font-size:11px;color:var(--portal-primary);font-weight:600;"><?= e($d['department_name'] ?? '') ?></div>
                            </div>
                            <a href="<?= BASE_URL ?>/portal/appointments/book?doctor_id=<?= $d['id'] ?>"
                               class="ms-auto btn-portal-outline flex-shrink-0" style="font-size:11px;padding:.22rem .6rem;">
                                Book
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Recent records -->
        <div class="portal-card portal-fade-in">
            <div class="portal-card-header">
                <span><i class="bi bi-file-medical me-2" style="color:var(--portal-primary);"></i>Recent Records</span>
                <a href="<?= BASE_URL ?>/portal/records" class="btn-portal-outline" style="font-size:11.5px;padding:.28rem .75rem;">All</a>
            </div>
            <div class="portal-card-body p-0">
                <?php if (empty($records)): ?>
                <div class="portal-empty" style="padding:1.5rem;">
                    <div style="font-size:13px;">No records yet.</div>
                </div>
                <?php else: ?>
                <ul class="list-unstyled mb-0">
                    <?php foreach ($records as $r): ?>
                    <li style="border-bottom:1px solid #f0f7ff;padding:.75rem 1.1rem;">
                        <a href="<?= BASE_URL ?>/portal/records/<?= $r['id'] ?>" class="text-decoration-none">
                            <div style="font-weight:600;font-size:13px;color:var(--portal-text);"><?= e(truncate($r['diagnosis'],55)) ?></div>
                            <div style="font-size:11.5px;color:var(--portal-text-muted);">
                                Dr. <?= e($r['doctor_name']) ?> &bull; <?= formatDate($r['visit_date']) ?>
                            </div>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>
