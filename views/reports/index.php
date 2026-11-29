<?php /** Reports index — navigation hub */ ?>

<h4 class="mb-4"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Reports</h4>

<div class="row g-3">
    <?php $reports = [
        ['icon'=>'people-fill',      'color'=>'primary',   'title'=>'Patient Report',     'desc'=>'Registered patients, demographics, trends',  'link'=>'reports/patients'],
        ['icon'=>'calendar-check',   'color'=>'info',      'title'=>'Appointment Report', 'desc'=>'Appointments by status, doctor, date range', 'link'=>'reports/appointments'],
        ['icon'=>'person-badge',     'color'=>'success',   'title'=>'Doctor Report',      'desc'=>'Doctor performance and appointment counts',  'link'=>'reports/doctors'],
        ['icon'=>'capsule-pill',     'color'=>'warning',   'title'=>'Pharmacy Report',    'desc'=>'Medicine dispensing and inventory summary',  'link'=>'reports/pharmacy'],
        ['icon'=>'receipt',          'color'=>'secondary', 'title'=>'Billing Report',     'desc'=>'Invoices, payments, outstanding balances',   'link'=>'reports/billing'],
        ['icon'=>'cash-stack',       'color'=>'danger',    'title'=>'Revenue Report',     'desc'=>'Daily revenue, payment methods, trends',     'link'=>'reports/revenue'],
    ]; ?>
    <?php foreach ($reports as $r): ?>
    <div class="col-md-6 col-lg-4">
        <a href="<?= url($r['link']) ?>" class="text-decoration-none">
        <div class="card h-100 border-0 shadow-sm hover-card">
            <div class="card-body d-flex align-items-start gap-3 p-4">
                <div class="rounded-3 p-3 bg-<?= $r['color'] ?> bg-opacity-10 text-<?= $r['color'] ?> flex-shrink-0">
                    <i class="bi bi-<?= $r['icon'] ?> fs-4"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1 text-dark"><?= $r['title'] ?></h6>
                    <p class="text-muted mb-0 small"><?= $r['desc'] ?></p>
                </div>
            </div>
        </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>
