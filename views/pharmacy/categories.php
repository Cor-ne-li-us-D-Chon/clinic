<?php /** @var array $categories */ ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-tags me-2 text-primary"></i>Medicine Categories</h4>
</div>

<div class="row g-3">
    <?php foreach ($categories as $c): ?>
    <div class="col-md-4 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="fw-semibold"><?= e($c['name']) ?></div>
                <?php if ($c['description']): ?>
                <small class="text-muted"><?= e(truncate($c['description'],80)) ?></small>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($categories)): ?>
    <div class="col-12 text-center text-muted py-4">No categories found.</div>
    <?php endif; ?>
</div>
