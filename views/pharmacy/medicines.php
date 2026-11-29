<?php /** @var array $paginator */ /** @var array $filters */ /** @var array $categories */ ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0"><i class="bi bi-capsule-pill me-2 text-primary"></i>Medicines
        <span class="badge bg-secondary ms-1"><?= number_format($paginator['total']) ?></span>
    </h4>
    <a href="<?= url('pharmacy/medicines/create') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Add Medicine
    </a>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Name, generic, code…"
                           value="<?= e($filters['search']) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $filters['category_id']==$c['id']?'selected':'' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="active"       <?= $filters['status']==='active'       ?'selected':'' ?>>Active</option>
                    <option value="inactive"     <?= $filters['status']==='inactive'     ?'selected':'' ?>>Inactive</option>
                    <option value="discontinued" <?= $filters['status']==='discontinued' ?'selected':'' ?>>Discontinued</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="<?= url('pharmacy/medicines') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Code</th><th>Medicine</th><th>Category</th><th>Form</th><th>Stock</th><th>Price</th><th>Expiry</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                <?php if (empty($paginator['data'])): ?>
                    <tr><td colspan="9" class="text-center text-muted py-5">No medicines found.</td></tr>
                <?php else: foreach ($paginator['data'] as $m): ?>
                    <tr>
                        <td><code class="small"><?= e($m['medicine_code']) ?></code></td>
                        <td>
                            <div class="fw-semibold"><?= e($m['name']) ?></div>
                            <small class="text-muted"><?= e($m['generic_name']??'') ?> <?= e($m['strength']??'') ?></small>
                        </td>
                        <td><small><?= e($m['category_name']??'—') ?></small></td>
                        <td><small class="text-capitalize"><?= e($m['dosage_form']??'—') ?></small></td>
                        <td>
                            <?php $stockClass = $m['quantity_in_stock']==0 ? 'text-danger fw-bold' : ($m['quantity_in_stock']<=$m['reorder_level'] ? 'text-warning fw-bold' : ''); ?>
                            <span class="<?= $stockClass ?>"><?= number_format($m['quantity_in_stock']) ?></span>
                            <small class="text-muted"> / <?= (int)$m['reorder_level'] ?></small>
                        </td>
                        <td><?= formatMoney($m['price_per_unit']) ?></td>
                        <td>
                            <?php if ($m['expiry_date']): ?>
                            <?php $daysLeft = (int)((strtotime($m['expiry_date']) - time()) / 86400); ?>
                            <span class="badge <?= $daysLeft <= 30 ? 'bg-danger' : ($daysLeft <= 90 ? 'bg-warning text-dark' : 'bg-light text-dark border') ?>">
                                <?= formatDate($m['expiry_date']) ?>
                            </span>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td><?= statusBadge($m['status']) ?></td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= url('pharmacy/medicines/'.$m['id'].'/edit') ?>" class="btn btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                <?php if (hasRole('admin')): ?>
                                <button class="btn btn-outline-danger delete-btn" data-id="<?= $m['id'] ?>" data-name="<?= e($m['name']) ?>"><i class="bi bi-trash"></i></button>
                                <form id="del-med-<?= $m['id'] ?>" action="<?= url('pharmacy/medicines/'.$m['id']) ?>" method="POST" class="d-none">
                                    <?= csrfField() ?><?= method('DELETE') ?>
                                </form>
                                <?php endif; ?>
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

<script>
document.querySelectorAll('.delete-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        if (confirm(`Delete medicine "${this.dataset.name}"?`)) {
            document.getElementById('del-med-' + this.dataset.id).submit();
        }
    });
});
</script>
