<?php /** @var array $expiring */ /** @var int $days */ ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0"><i class="bi bi-calendar-x me-2 text-danger"></i>Expiry Tracking</h4>
    <form method="GET" class="d-flex gap-2 align-items-center">
        <label class="form-label mb-0 small">Show expiring within:</label>
        <select name="days" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <?php foreach ([7,14,30,60,90] as $d): ?>
            <option value="<?= $d ?>" <?= $days==$d?'selected':'' ?>><?= $d ?> days</option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Code</th><th>Medicine</th><th>Batch</th><th>Stock</th><th>Expiry Date</th><th>Days Left</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if (empty($expiring)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">
                        <i class="bi bi-check-circle text-success fs-2 d-block mb-2"></i>No medicines expiring within <?= $days ?> days.
                    </td></tr>
                <?php else: foreach ($expiring as $m): ?>
                    <?php $daysLeft = (int)((strtotime($m['expiry_date']) - time()) / 86400); ?>
                    <tr>
                        <td><code class="small"><?= e($m['medicine_code']) ?></code></td>
                        <td>
                            <div class="fw-semibold"><?= e($m['name']) ?></div>
                            <small class="text-muted"><?= e($m['strength']??'') ?></small>
                        </td>
                        <td><small><?= e($m['batch_number']??'—') ?></small></td>
                        <td><?= number_format($m['quantity_in_stock']) ?></td>
                        <td><?= formatDate($m['expiry_date']) ?></td>
                        <td>
                            <span class="badge <?= $daysLeft <= 7 ? 'bg-danger' : ($daysLeft <= 30 ? 'bg-warning text-dark' : 'bg-secondary') ?>">
                                <?= $daysLeft ?> days
                            </span>
                        </td>
                        <td>
                            <a href="<?= url('pharmacy/medicines/'.$m['id'].'/edit') ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
