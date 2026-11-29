<?php /** @var array $data */ /** @var array $filters */ ?>

<?php require VIEWS_PATH . '/reports/_filters.php'; ?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card text-center"><div class="card-body">
            <div class="fs-3 fw-bold text-success"><?= formatMoney($data['total']) ?></div>
            <div class="text-muted">Total Revenue</div>
        </div></div>
    </div>
    <?php foreach ($data['by_method'] as $m): ?>
    <div class="col-md-4">
        <div class="card text-center"><div class="card-body">
            <div class="fs-4 fw-bold"><?= formatMoney($m['total']) ?></div>
            <div class="text-muted text-capitalize"><?= str_replace('_',' ',$m['payment_method']) ?> (<?= $m['cnt'] ?>)</div>
        </div></div>
    </div>
    <?php endforeach; ?>
</div>

<div class="card mb-3">
    <div class="card-header fw-semibold"><i class="bi bi-bar-chart me-2 text-success"></i>Daily Revenue</div>
    <div class="card-body">
        <canvas id="revenueChart" height="80"></canvas>
    </div>
</div>

<div class="card">
    <div class="card-header fw-semibold">Daily Breakdown</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead><tr><th>Date</th><th>Revenue</th><th>Transactions</th></tr></thead>
                <tbody>
                <?php foreach ($data['daily'] as $d): ?>
                <tr>
                    <td><?= formatDate($d['date']) ?></td>
                    <td class="fw-semibold text-success"><?= formatMoney($d['revenue']) ?></td>
                    <td><?= $d['transactions'] ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($data['daily'])): ?>
                <tr><td colspan="3" class="text-center text-muted py-4">No revenue data for selected period.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const ctx = document.getElementById('revenueChart');
if (ctx) {
    const labels = <?= json_encode(array_column($data['daily'], 'date')) ?>;
    const values = <?= json_encode(array_map('floatval', array_column($data['daily'], 'revenue'))) ?>;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels,
            datasets: [{ label: 'Revenue (RWF)', data: values, backgroundColor: 'rgba(25,135,84,0.15)', borderColor: '#198754', borderWidth: 2, borderRadius: 4 }]
        },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true }, x: { grid: { display: false } } } }
    });
}
</script>
