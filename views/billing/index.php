<?php /** @var array $paginator */ /** @var array $filters */ ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0"><i class="bi bi-receipt me-2 text-primary"></i>Billing
        <span class="badge bg-secondary ms-1"><?= number_format($paginator['total']) ?></span>
    </h4>
    <a href="<?= url('billing/create') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>New Invoice
    </a>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Patient, invoice #…"
                           value="<?= e($filters['search']) ?>">
                </div>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <?php foreach (['pending','partial','paid','waived','cancelled'] as $s): ?>
                    <option value="<?= $s ?>" <?= $filters['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= e($filters['date_from']) ?>">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= e($filters['date_to']) ?>">
            </div>
            <div class="col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="<?= url('billing') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Invoice #</th><th>Patient</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th><th>Date</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                <?php if (empty($paginator['data'])): ?>
                    <tr><td colspan="8" class="text-center text-muted py-5">No invoices found.</td></tr>
                <?php else: foreach ($paginator['data'] as $inv): ?>
                    <tr>
                        <td><code class="text-primary small"><?= e($inv['invoice_no']) ?></code></td>
                        <td>
                            <div class="fw-semibold"><?= e($inv['patient_name']??'—') ?></div>
                            <small class="text-muted"><?= e($inv['patient_phone']??'') ?></small>
                        </td>
                        <td class="fw-semibold"><?= formatMoney($inv['total_amount']) ?></td>
                        <td class="text-success"><?= formatMoney($inv['amount_paid']) ?></td>
                        <td class="<?= $inv['balance_due']>0?'text-danger fw-semibold':'' ?>"><?= formatMoney($inv['balance_due']) ?></td>
                        <td><?= statusBadge($inv['payment_status']) ?></td>
                        <td><small class="text-muted"><?= formatDate($inv['created_at']) ?></small></td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= url('billing/'.$inv['id']) ?>" class="btn btn-outline-info"><i class="bi bi-eye"></i></a>
                                <a href="<?= url('billing/'.$inv['id'].'/receipt') ?>" class="btn btn-outline-secondary" target="_blank" title="Receipt"><i class="bi bi-printer"></i></a>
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
