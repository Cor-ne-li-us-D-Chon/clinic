<?php /** @var array $data */ /** @var array $filters */ ?>

<?php require VIEWS_PATH . '/reports/_filters.php'; ?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card text-center"><div class="card-body">
            <div class="fs-3 fw-bold text-primary"><?= number_format($data['total']) ?></div>
            <div class="text-muted">Total Invoices</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card text-center"><div class="card-body">
            <div class="fs-3 fw-bold text-success"><?= formatMoney($data['totals']['paid']??0) ?></div>
            <div class="text-muted">Total Collected</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card text-center"><div class="card-body">
            <div class="fs-3 fw-bold text-danger"><?= formatMoney($data['totals']['balance']??0) ?></div>
            <div class="text-muted">Outstanding</div>
        </div></div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Invoices</span>
        <a href="<?= url('reports/export/excel?type=billing&date_from='.$filters['date_from'].'&date_to='.$filters['date_to']) ?>"
           class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead><tr><th>Invoice #</th><th>Patient</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                <?php foreach ($data['rows'] as $inv): ?>
                <tr>
                    <td><code class="small"><?= e($inv['invoice_no']) ?></code></td>
                    <td><?= e($inv['patient_name']??'—') ?></td>
                    <td><?= formatMoney($inv['total_amount']) ?></td>
                    <td class="text-success"><?= formatMoney($inv['amount_paid']) ?></td>
                    <td class="<?= $inv['balance_due']>0?'text-danger':'' ?>"><?= formatMoney($inv['balance_due']) ?></td>
                    <td><?= statusBadge($inv['payment_status']) ?></td>
                    <td><?= formatDate($inv['created_at']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($data['rows'])): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No data for selected period.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
