<?php /** @var array $paginator */ /** @var array $categories */ ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Low Stock Medicines</h4>
    <a href="<?= url('pharmacy/medicines/create') ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Add Medicine</a>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Code</th><th>Medicine</th><th>Category</th><th>Stock</th><th>Reorder Level</th><th>Expiry</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if (empty($paginator['data'])): ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">
                        <i class="bi bi-check-circle text-success fs-2 d-block mb-2"></i>All stock levels are OK.
                    </td></tr>
                <?php else: foreach ($paginator['data'] as $m): ?>
                    <tr>
                        <td><code class="small"><?= e($m['medicine_code']) ?></code></td>
                        <td>
                            <div class="fw-semibold"><?= e($m['name']) ?></div>
                            <small class="text-muted"><?= e($m['generic_name']??'') ?> <?= e($m['strength']??'') ?></small>
                        </td>
                        <td><small><?= e($m['category_name']??'—') ?></small></td>
                        <td>
                            <span class="badge <?= $m['quantity_in_stock']==0?'bg-danger':'bg-warning text-dark' ?> fs-6">
                                <?= number_format($m['quantity_in_stock']) ?>
                            </span>
                        </td>
                        <td><?= number_format($m['reorder_level']) ?></td>
                        <td><?= $m['expiry_date'] ? formatDate($m['expiry_date']) : '—' ?></td>
                        <td>
                            <a href="<?= url('pharmacy/medicines/'.$m['id'].'/edit') ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil me-1"></i>Restock
                            </a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
