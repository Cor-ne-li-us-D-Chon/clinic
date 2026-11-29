<?php /** @var array $stats */ /** @var array $lowStock */ /** @var array $expiring */ ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-capsule me-2 text-primary"></i>Pharmacy Overview</h4>
    <div class="d-flex gap-2">
        <a href="<?= url('pharmacy/medicines/create') ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Add Medicine</a>
        <a href="<?= url('pharmacy/dispense') ?>" class="btn btn-outline-success btn-sm"><i class="bi bi-bag-plus me-1"></i>Dispense</a>
    </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
    <?php $cards = [
        ['icon'=>'capsule-pill',    'color'=>'primary',   'value'=>$stats['total'],        'label'=>'Total Medicines',  'link'=>'pharmacy/medicines'],
        ['icon'=>'exclamation-triangle-fill','color'=>'warning','value'=>$stats['low_stock'],'label'=>'Low Stock',      'link'=>'pharmacy/stock'],
        ['icon'=>'x-circle-fill',   'color'=>'danger',    'value'=>$stats['out_of_stock'], 'label'=>'Out of Stock',     'link'=>'pharmacy/stock'],
        ['icon'=>'calendar-x-fill', 'color'=>'secondary', 'value'=>$stats['expiring'],     'label'=>'Expiring (30d)',   'link'=>'pharmacy/expiry'],
    ]; ?>
    <?php foreach ($cards as $c): ?>
    <div class="col-6 col-md-3">
        <a href="<?= url($c['link']) ?>" class="text-decoration-none">
        <div class="card stat-card stat-card-<?= $c['color'] ?>">
            <div class="card-body d-flex align-items-center gap-3 py-3">
                <div class="stat-icon bg-<?= $c['color'] ?> bg-opacity-10 text-<?= $c['color'] ?>">
                    <i class="bi bi-<?= $c['icon'] ?>"></i>
                </div>
                <div>
                    <div class="fw-bold fs-5"><?= number_format($c['value']) ?></div>
                    <div class="text-dark fw-semibold" style="font-size:12px;"><?= $c['label'] ?></div>
                </div>
            </div>
        </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <!-- Low Stock -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Low Stock</span>
                <a href="<?= url('pharmacy/stock') ?>" class="btn btn-sm btn-outline-warning">View All</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($lowStock)): ?>
                <div class="text-center text-muted py-4"><i class="bi bi-check-circle text-success fs-3 d-block mb-2"></i>All stock levels OK</div>
                <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach (array_slice($lowStock, 0, 8) as $m): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-3 py-2">
                        <div>
                            <div class="fw-semibold" style="font-size:13px;"><?= e($m['name']) ?></div>
                            <small class="text-muted"><?= e($m['category_name']??'') ?></small>
                        </div>
                        <div class="text-end">
                            <span class="badge <?= $m['quantity_in_stock']==0?'bg-danger':'bg-warning text-dark' ?>">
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
    </div>

    <!-- Expiring -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-calendar-x me-2 text-danger"></i>Expiring Soon (30 days)</span>
                <a href="<?= url('pharmacy/expiry') ?>" class="btn btn-sm btn-outline-danger">View All</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($expiring)): ?>
                <div class="text-center text-muted py-4"><i class="bi bi-check-circle text-success fs-3 d-block mb-2"></i>No medicines expiring soon</div>
                <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach (array_slice($expiring, 0, 8) as $m): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-3 py-2">
                        <div>
                            <div class="fw-semibold" style="font-size:13px;"><?= e($m['name']) ?></div>
                            <small class="text-muted"><?= e($m['batch_number']??'') ?></small>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-danger"><?= formatDate($m['expiry_date']) ?></span>
                            <div style="font-size:10px;" class="text-muted"><?= (int)$m['quantity_in_stock'] ?> units</div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
