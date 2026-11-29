<?php
/** @var array $stats  */ /** @var array $charts */ /** @var array $recent */ /** @var array $alerts */ /** @var string $role */
$user = Session::getUser();
$hour = (int)date('H');
$greeting = $hour < 12 ? 'Good Morning' : ($hour < 17 ? 'Good Afternoon' : 'Good Evening');
$firstName = explode(' ', trim($user['name'] ?? 'User'))[0];
?>
<!-- ─── Page Header ────────────────────────────────────────────────────── -->
<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1 fw-bold"><?= e($greeting) ?>, <?= e($firstName) ?>! 👋</h4>
        <p class="text-muted mb-0"><i class="bi bi-calendar3 me-1"></i><?= date('l, d F Y') ?> &middot; <span class="text-capitalize"><?= e($user['role_name'] ?? $role) ?></span></p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <?php if (in_array($role, ['admin','receptionist'])): ?>
        <a href="<?= url('patients/create') ?>" class="btn btn-primary btn-sm"><i class="bi bi-person-plus me-1"></i>New Patient</a>
        <a href="<?= url('appointments/create') ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-calendar-plus me-1"></i>Book Appointment</a>
        <?php elseif ($role === 'doctor'): ?>
        <a href="<?= url('appointments?status=pending') ?>" class="btn btn-primary btn-sm"><i class="bi bi-calendar-check me-1"></i>My Schedule</a>
        <?php elseif ($role === 'pharmacist'): ?>
        <a href="<?= url('pharmacy/dispense') ?>" class="btn btn-primary btn-sm"><i class="bi bi-capsule me-1"></i>Dispense Medicine</a>
        <?php elseif ($role === 'accountant'): ?>
        <a href="<?= url('billing/create') ?>" class="btn btn-primary btn-sm"><i class="bi bi-receipt me-1"></i>New Invoice</a>
        <?php endif; ?>
    </div>
</div>

<!-- ─── System Alerts ──────────────────────────────────────────────────── -->
<?php if (!empty($alerts) && in_array($role, ['admin','pharmacist','accountant'])): ?>
<div class="mb-4">
    <?php foreach ($alerts as $alert): ?>
    <div class="alert alert-<?= $alert['type'] ?> alert-dismissible d-flex align-items-center py-2 mb-2 fade show" role="alert">
        <i class="bi bi-<?= $alert['icon'] ?> me-2 flex-shrink-0"></i>
        <span class="me-auto"><?= e($alert['message']) ?></span>
        <a href="<?= e($alert['link']) ?>" class="btn btn-sm btn-<?= $alert['type'] === 'secondary' ? 'outline-secondary' : $alert['type'] ?> me-2"><?= e($alert['label']) ?></a>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ─── Stat Cards ─────────────────────────────────────────────────────── -->
<div class="row g-3 mb-4" id="stat-cards">
<?php if ($role === 'admin' || $role === 'receptionist'): ?>
    <?php $cards = [
        ['icon'=>'people-fill',      'color'=>'primary',   'value'=>$stats['total_patients']??0,      'label'=>'Total Patients',    'sub'=>'+'.($stats['new_patients_month']??0).' this month', 'link'=>'patients'],
        ['icon'=>'calendar-check-fill','color'=>'info',    'value'=>$stats['today_appointments']??0,  'label'=>'Today\'s Appts',    'sub'=>($stats['completed_today']??0).' completed', 'link'=>'appointments'],
        ['icon'=>'hourglass-split',  'color'=>'warning',   'value'=>$stats['pending_appointments']??0,'label'=>'Pending Appts',    'sub'=>'awaiting approval', 'link'=>'appointments?status=pending'],
        ['icon'=>'person-badge-fill','color'=>'success',   'value'=>$stats['total_doctors']??0,       'label'=>'Active Doctors',    'sub'=>'in clinic', 'link'=>'doctors'],
    ]; ?>
<?php elseif ($role === 'doctor'): ?>
    <?php $cards = [
        ['icon'=>'calendar-day-fill','color'=>'primary',  'value'=>$stats['my_appointments_today']??0,'label'=>'My Appointments Today','sub'=>'scheduled','link'=>'appointments'],
        ['icon'=>'hourglass-split',  'color'=>'warning',  'value'=>$stats['my_pending']??0,           'label'=>'Pending Approval',    'sub'=>'from patients','link'=>'appointments?status=pending'],
        ['icon'=>'people-fill',      'color'=>'success',  'value'=>$stats['my_patients']??0,          'label'=>'My Patients',         'sub'=>'total served','link'=>'patients'],
        ['icon'=>'file-medical-fill','color'=>'info',     'value'=>$stats['total_patients']??0,        'label'=>'Total Patients',      'sub'=>'in clinic','link'=>'patients'],
    ]; ?>
<?php elseif ($role === 'pharmacist'): ?>
    <?php $cards = [
        ['icon'=>'capsule-pill',     'color'=>'primary',  'value'=>$stats['total_medicines']??0,  'label'=>'Total Medicines',  'sub'=>'in formulary','link'=>'pharmacy/medicines'],
        ['icon'=>'exclamation-triangle-fill','color'=>'warning','value'=>$stats['low_stock']??0,'label'=>'Low Stock',        'sub'=>'below reorder level','link'=>'pharmacy/stock'],
        ['icon'=>'calendar-x-fill', 'color'=>'danger',   'value'=>$stats['expiring_soon']??0,    'label'=>'Expiring Soon',    'sub'=>'within 30 days','link'=>'pharmacy/expiry'],
        ['icon'=>'x-circle-fill',   'color'=>'secondary','value'=>$stats['out_of_stock']??0,     'label'=>'Out of Stock',     'sub'=>'need restocking','link'=>'pharmacy/stock'],
    ]; ?>
<?php elseif ($role === 'accountant'): ?>
    <?php $cards = [
        ['icon'=>'cash-stack',       'color'=>'success',  'value'=>formatMoney($stats['revenue_today']??0), 'label'=>'Revenue Today',    'sub'=>'collected','link'=>'billing'],
        ['icon'=>'currency-exchange','color'=>'primary',  'value'=>formatMoney($stats['revenue_month']??0), 'label'=>'Monthly Revenue',  'sub'=>date('F'),'link'=>'reports/revenue'],
        ['icon'=>'receipt-cutoff',   'color'=>'warning',  'value'=>formatMoney($stats['outstanding']??0),   'label'=>'Outstanding',      'sub'=>'balance due','link'=>'billing?status=partial'],
        ['icon'=>'file-earmark-text-fill','color'=>'info','value'=>$stats['invoices_today']??0,            'label'=>'Invoices Today',   'sub'=>'generated','link'=>'billing'],
    ]; ?>
<?php else: ?>
    <?php $cards = [
        ['icon'=>'people-fill',      'color'=>'primary',  'value'=>$stats['total_patients']??0,      'label'=>'Total Patients',  'sub'=>'registered','link'=>'patients'],
        ['icon'=>'calendar-check',   'color'=>'info',     'value'=>$stats['today_appointments']??0,  'label'=>'Today Appts',     'sub'=>'scheduled','link'=>'appointments'],
        ['icon'=>'hourglass-split',  'color'=>'warning',  'value'=>$stats['pending_appointments']??0,'label'=>'Pending',         'sub'=>'needs action','link'=>'appointments'],
        ['icon'=>'person-badge',     'color'=>'success',  'value'=>$stats['total_doctors']??0,       'label'=>'Doctors',         'sub'=>'active','link'=>'doctors'],
    ]; ?>
<?php endif; ?>

<?php foreach ($cards as $card): ?>
    <div class="col-6 col-md-3">
        <a href="<?= url($card['link']) ?>" class="text-decoration-none">
        <div class="card stat-card stat-card-<?= $card['color'] ?> h-100">
            <div class="card-body d-flex align-items-center gap-3 py-3">
                <div class="stat-icon bg-<?= $card['color'] ?> bg-opacity-10 text-<?= $card['color'] ?>">
                    <i class="bi bi-<?= $card['icon'] ?>"></i>
                </div>
                <div class="overflow-hidden">
                    <div class="fw-bold fs-5 lh-1 mb-1"><?= is_numeric($card['value']) ? number_format($card['value']) : e($card['value']) ?></div>
                    <div class="text-dark fw-semibold" style="font-size:12px;"><?= e($card['label']) ?></div>
                    <div class="text-muted" style="font-size:11px;"><?= e($card['sub']) ?></div>
                </div>
            </div>
        </div>
        </a>
    </div>
<?php endforeach; ?>
</div>

<!-- ─── Charts Row ─────────────────────────────────────────────────────── -->
<div class="row g-3 mb-4">

    <!-- Appointments trend -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Appointments — Last 14 Days</span>
                <a href="<?= url('appointments') ?>" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <canvas id="appointmentsChart" height="95"></canvas>
            </div>
        </div>
    </div>

    <!-- Status donut -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header fw-semibold">
                <i class="bi bi-pie-chart me-2 text-success"></i>Appointment Status
            </div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center pb-2">
                <canvas id="statusDonut" width="180" height="180"></canvas>
                <div id="donut-legend" class="mt-3 d-flex flex-wrap justify-content-center gap-2 w-100"></div>
            </div>
        </div>
    </div>

</div>

<!-- ─── Second Charts Row ─────────────────────────────────────────────── -->
<div class="row g-3 mb-4">

    <!-- Monthly patients -->
    <div class="col-lg-<?= in_array($role, ['admin','accountant']) ? '6' : '8' ?>">
        <div class="card h-100">
            <div class="card-header fw-semibold">
                <i class="bi bi-person-lines-fill me-2 text-info"></i>New Patients — Last 6 Months
            </div>
            <div class="card-body">
                <canvas id="patientsChart" height="110"></canvas>
            </div>
        </div>
    </div>

    <?php if (in_array($role, ['admin','accountant'])): ?>
    <!-- Revenue chart -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header fw-semibold">
                <i class="bi bi-cash-coin me-2 text-success"></i>Revenue — Last 6 Months (RWF)
            </div>
            <div class="card-body">
                <canvas id="revenueChart" height="110"></canvas>
            </div>
        </div>
    </div>
    <?php else: ?>
    <!-- Departments load -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header fw-semibold">
                <i class="bi bi-building me-2 text-secondary"></i>Department Load
            </div>
            <div class="card-body">
                <canvas id="deptChart" height="170"></canvas>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div>

<!-- ─── Data Tables Row ───────────────────────────────────────────────── -->
<div class="row g-3 mb-4">

    <!-- Recent / Upcoming Appointments -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-calendar-event me-2 text-primary"></i>
                    <?= in_array($role,['admin','receptionist']) ? 'Upcoming Appointments' : 'Recent Appointments' ?>
                </span>
                <a href="<?= url('appointments') ?>" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead><tr>
                            <th>Patient</th><th>Doctor</th><th>Date & Time</th><th>Type</th><th>Status</th>
                        </tr></thead>
                        <tbody>
                        <?php $appts = in_array($role,['admin','receptionist']) ? ($recent['upcoming'] ?? []) : ($recent['appointments'] ?? []); ?>
                        <?php if (empty($appts)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4"><i class="bi bi-calendar-x fs-3 d-block mb-2 opacity-50"></i>No appointments found.</td></tr>
                        <?php else: foreach ($appts as $a): ?>
                            <tr data-href="<?= url('appointments/'.$a['id']) ?>" style="cursor:pointer;">
                                <td><div class="fw-semibold" style="font-size:13px;"><?= e($a['patient_name']??'—') ?></div></td>
                                <td><small class="text-muted">Dr. <?= e($a['doctor_name']??'—') ?></small></td>
                                <td>
                                    <div style="font-size:12px;"><?= formatDate($a['appointment_date']) ?></div>
                                    <small class="text-muted"><?= !empty($a['appointment_time']) ? date('h:i A', strtotime($a['appointment_time'])) : '' ?></small>
                                </td>
                                <td><span class="badge bg-light text-dark border" style="font-size:10px;"><?= ucfirst(str_replace('_',' ',$a['type'])) ?></span></td>
                                <td><?= statusBadge($a['status']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Right panel: varies by role -->
    <div class="col-lg-5">
        <?php if (in_array($role, ['admin','pharmacist'])): ?>
        <!-- Low Stock Alert Panel -->
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-exclamation-triangle me-2 text-danger"></i>Low Stock Alerts</span>
                <a href="<?= url('pharmacy/stock') ?>" class="btn btn-sm btn-outline-danger">Manage</a>
            </div>
            <div class="card-body p-0">
                <?php $lowStock = $recent['low_stock'] ?? []; ?>
                <?php if (empty($lowStock)): ?>
                <div class="text-center text-muted py-5"><i class="bi bi-check-circle text-success fs-2 d-block mb-2"></i>All stock levels OK</div>
                <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($lowStock as $m): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-3 py-2">
                        <div>
                            <div class="fw-semibold" style="font-size:13px;"><?= e($m['name']) ?></div>
                            <small class="text-muted"><?= e($m['category_name']??'') ?></small>
                        </div>
                        <div class="text-end">
                            <span class="badge <?= $m['quantity_in_stock']==0 ? 'bg-danger' : 'bg-warning text-dark' ?>">
                                <?= (int)$m['quantity_in_stock'] ?> left
                            </span>
                            <div style="font-size:10px;" class="text-muted">Min: <?= (int)$m['reorder_level'] ?></div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
        <?php elseif (in_array($role, ['accountant'])): ?>
        <!-- Outstanding Invoices -->
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-receipt me-2 text-warning"></i>Outstanding Invoices</span>
                <a href="<?= url('billing') ?>" class="btn btn-sm btn-outline-warning">View All</a>
            </div>
            <div class="card-body p-0">
                <?php $unpaid = $recent['unpaid'] ?? []; ?>
                <?php if (empty($unpaid)): ?>
                <div class="text-center text-muted py-5"><i class="bi bi-check-circle text-success fs-2 d-block mb-2"></i>No outstanding invoices</div>
                <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($unpaid as $inv): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-3 py-2">
                        <div>
                            <div class="fw-semibold" style="font-size:13px;"><?= e($inv['patient_name']??'—') ?></div>
                            <small class="text-muted"><?= e($inv['invoice_no']) ?></small>
                        </div>
                        <div class="text-end">
                            <?= statusBadge($inv['payment_status']) ?>
                            <div class="fw-bold text-danger" style="font-size:12px;"><?= formatMoney($inv['balance_due']) ?></div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
        <?php else: ?>
        <!-- Recent Patients -->
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-people me-2 text-info"></i>Recently Registered</span>
                <a href="<?= url('patients') ?>" class="btn btn-sm btn-outline-info">View All</a>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                <?php foreach (($recent['patients']??[]) as $p): ?>
                    <li class="list-group-item d-flex align-items-center gap-3 px-3 py-2">
                        <img src="<?= avatarUrl($p['photo']??null,$p['name']) ?>" class="rounded-circle" style="width:34px;height:34px;object-fit:cover;">
                        <div class="flex-fill overflow-hidden">
                            <div class="fw-semibold text-truncate" style="font-size:13px;"><?= e($p['name']) ?></div>
                            <small class="text-muted"><?= e($p['phone']) ?> · <?= calculateAge($p['date_of_birth']) ?>y</small>
                        </div>
                        <small class="text-muted"><?= timeAgo($p['created_at']) ?></small>
                    </li>
                <?php endforeach; ?>
                <?php if (empty($recent['patients']??[])): ?>
                    <li class="list-group-item text-center text-muted py-3">No patients yet.</li>
                <?php endif; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>
    </div>

</div>

<!-- ─── Activity Log Row ───────────────────────────────────────────────── -->
<?php if ($role === 'admin'): ?>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-shield-check me-2 text-primary"></i>Recent Activity Log</span>
                <a href="<?= url('admin/audit-logs') ?>" class="btn btn-sm btn-outline-secondary">Full Log</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Module</th></tr></thead>
                        <tbody>
                        <?php foreach (($recent['activity']??[]) as $log):
                            $ac = ['login'=>'success','created'=>'primary','updated'=>'warning','deleted'=>'danger','logout'=>'secondary'];
                            $clr = $ac[$log['action']] ?? 'secondary';
                        ?>
                            <tr>
                                <td><small class="text-muted"><?= timeAgo($log['created_at']) ?></small></td>
                                <td><small class="fw-semibold"><?= e($log['user_name']??'System') ?></small></td>
                                <td><span class="badge bg-<?= $clr ?> bg-opacity-15 text-<?= $clr ?>" style="font-size:10px;"><?= ucfirst(str_replace('_',' ',$log['action'])) ?></span></td>
                                <td><small class="text-muted"><?= ucfirst($log['module']) ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header fw-semibold"><i class="bi bi-building me-2 text-secondary"></i>Department Load</div>
            <div class="card-body"><canvas id="deptChart" height="200"></canvas></div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ─── Chart Scripts ──────────────────────────────────────────────────── -->
<script>
(function() {
    const apptData    = <?= json_encode($charts['appointments'] ?? ['labels'=>[],'data'=>[]]) ?>;
    const statusData  = <?= json_encode($charts['appointment_status'] ?? []) ?>;
    const patData     = <?= json_encode($charts['patients_monthly'] ?? ['labels'=>[],'data'=>[]]) ?>;
    const revData     = <?= json_encode($charts['revenue'] ?? ['labels'=>[],'data'=>[]]) ?>;
    const deptData    = <?= json_encode($charts['departments'] ?? ['labels'=>[],'data'=>[]]) ?>;

    const palette = ['#0d6efd','#198754','#ffc107','#dc3545','#6c757d','#0dcaf0','#fd7e14'];

    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.font.size   = 12;

    // 1. Appointments Bar Chart
    const apptCtx = document.getElementById('appointmentsChart');
    if (apptCtx) new Chart(apptCtx, {
        type: 'bar',
        data: {
            labels: apptData.labels,
            datasets: [{
                label: 'Appointments',
                data: apptData.data,
                backgroundColor: 'rgba(13,110,253,0.12)',
                borderColor: '#0d6efd',
                borderWidth: 2,
                borderRadius: 6,
                hoverBackgroundColor: 'rgba(13,110,253,0.25)',
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } }, x: { grid: { display: false } } }
        }
    });

    // 2. Status Donut
    const donutCtx = document.getElementById('statusDonut');
    if (donutCtx && Object.keys(statusData).length) {
        const labels = Object.keys(statusData).map(k => k.charAt(0).toUpperCase() + k.slice(1).replace('_',' '));
        const values = Object.values(statusData);
        const colors = ['#ffc107','#0d6efd','#198754','#6c757d','#dc3545','#212529'];
        new Chart(donutCtx, {
            type: 'doughnut',
            data: { labels, datasets: [{ data: values, backgroundColor: colors, borderWidth: 2, borderColor: '#fff' }] },
            options: { responsive: false, cutout: '68%', plugins: { legend: { display: false } } }
        });
        const leg = document.getElementById('donut-legend');
        if (leg) labels.forEach((l, i) => {
            if (values[i] === 0) return;
            leg.innerHTML += `<div class="d-flex align-items-center gap-1" style="font-size:11px;">
                <div style="width:9px;height:9px;border-radius:50%;background:${colors[i]};flex-shrink:0;"></div>
                <span>${l}: <b>${values[i]}</b></span></div>`;
        });
    }

    // 3. Monthly Patients Line Chart
    const patCtx = document.getElementById('patientsChart');
    if (patCtx) new Chart(patCtx, {
        type: 'line',
        data: {
            labels: patData.labels,
            datasets: [{
                label: 'New Patients',
                data: patData.data,
                borderColor: '#0dcaf0',
                backgroundColor: 'rgba(13,202,240,0.08)',
                borderWidth: 2,
                pointRadius: 5,
                pointBackgroundColor: '#0dcaf0',
                tension: 0.4,
                fill: true,
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } }, x: { grid: { display: false } } } }
    });

    // 4. Revenue Line Chart (admin/accountant)
    const revCtx = document.getElementById('revenueChart');
    if (revCtx && revData.labels) new Chart(revCtx, {
        type: 'line',
        data: {
            labels: revData.labels,
            datasets: [{
                label: 'Revenue (RWF)',
                data: revData.data,
                borderColor: '#198754',
                backgroundColor: 'rgba(25,135,84,0.08)',
                borderWidth: 2,
                pointRadius: 5,
                pointBackgroundColor: '#198754',
                tension: 0.4,
                fill: true,
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true }, x: { grid: { display: false } } } }
    });

    // 5. Department Horizontal Bar
    const deptCtx = document.getElementById('deptChart');
    if (deptCtx && deptData.labels) new Chart(deptCtx, {
        type: 'bar',
        data: {
            labels: deptData.labels,
            datasets: [{
                label: 'Appointments',
                data: deptData.data,
                backgroundColor: palette.map(c => c + '33'),
                borderColor: palette,
                borderWidth: 2,
                borderRadius: 4,
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } }, y: { grid: { display: false } } }
        }
    });
})();

// Row click navigation
document.querySelectorAll('tr[data-href]').forEach(row => {
    row.addEventListener('click', () => window.location.href = row.dataset.href);
});
</script>
