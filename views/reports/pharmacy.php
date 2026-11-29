<?php /** @var array $data */ ?>

<div class="card">
    <div class="card-header fw-semibold"><i class="bi bi-capsule me-2 text-primary"></i>Medicine Dispensing Summary</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Code</th><th>Medicine</th><th>Category</th><th>Stock</th><th>Dispensed</th><th>Price/Unit</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($data['medicines'] as $m): ?>
                <tr>
                    <td><code class="small"><?= e($m['medicine_code']) ?></code></td>
                    <td>
                        <div class="fw-semibold"><?= e($m['name']) ?></div>
                        <small class="text-muted"><?= e($m['strength']??'') ?></small>
                    </td>
                    <td><?= e($m['category_name']??'—') ?></td>
                    <td><?= number_format($m['quantity_in_stock']) ?></td>
                    <td><?= number_format($m['total_dispensed']) ?></td>
                    <td><?= formatMoney($m['price_per_unit']) ?></td>
                    <td><?= statusBadge($m['status']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($data['medicines'])): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No data found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
