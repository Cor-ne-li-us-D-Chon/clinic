<?php /** @var string $type */ /** @var array $data */ /** @var array $filters */ ?>
<div class="container py-4">
    <div class="text-center mb-4">
        <h4><?= e(APP_NAME) ?> — <?= ucfirst($type) ?> Report</h4>
        <p class="text-muted">Period: <?= formatDate($filters['date_from']) ?> to <?= formatDate($filters['date_to']) ?> &middot; Generated: <?= date('d/m/Y H:i') ?></p>
    </div>
    <?php if ($type === 'patients' && !empty($data['rows'])): ?>
    <table class="table table-bordered table-sm">
        <thead class="table-dark"><tr><th>Patient ID</th><th>Name</th><th>Phone</th><th>Gender</th><th>Age</th><th>Status</th><th>Registered</th></tr></thead>
        <tbody>
        <?php foreach ($data['rows'] as $p): ?>
        <tr><td><?= e($p['patient_id']) ?></td><td><?= e($p['name']) ?></td><td><?= e($p['phone']) ?></td>
            <td class="text-capitalize"><?= e($p['gender']) ?></td><td><?= calculateAge($p['date_of_birth']) ?></td>
            <td><?= e($p['status']) ?></td><td><?= formatDate($p['created_at']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php elseif ($type === 'billing' && !empty($data['rows'])): ?>
    <table class="table table-bordered table-sm">
        <thead class="table-dark"><tr><th>Invoice #</th><th>Patient</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($data['rows'] as $inv): ?>
        <tr><td><?= e($inv['invoice_no']) ?></td><td><?= e($inv['patient_name']??'—') ?></td>
            <td><?= formatMoney($inv['total_amount']) ?></td><td><?= formatMoney($inv['amount_paid']) ?></td>
            <td><?= formatMoney($inv['balance_due']) ?></td><td><?= e($inv['payment_status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p class="text-muted text-center">No data available for this report.</p>
    <?php endif; ?>
    <p class="text-muted small text-center mt-3">Total records: <?= count($data['rows'] ?? []) ?></p>
</div>
