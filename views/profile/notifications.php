<?php /** @var array $notifications */ /** @var array $paginator */ ?>
<div class="page-header">
    <h4><i class="bi bi-bell me-2 text-primary"></i>Notifications</h4>
    <?php if (!empty($notifications)): ?>
    <form action="<?= url('notifications/read-all') ?>" method="POST">
        <?= csrfField() ?>
        <button type="submit" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-check-all me-1"></i>Mark All Read
        </button>
    </form>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($notifications)): ?>
        <div class="text-center text-muted py-5">
            <i class="bi bi-bell-slash fs-1 d-block mb-3 opacity-50"></i>
            <p class="mb-0">You have no notifications.</p>
        </div>
        <?php else: ?>
        <div class="list-group list-group-flush">
            <?php foreach ($notifications as $n): ?>
            <div class="list-group-item list-group-item-action <?= !$n['is_read'] ? 'bg-light' : '' ?> px-4 py-3">
                <div class="d-flex gap-3 align-items-start">
                    <div class="notification-icon mt-1">
                        <div class="bg-primary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center"
                             style="width:40px;height:40px;">
                            <i class="bi bi-<?= e($n['icon'] ?? 'bell') ?> text-primary"></i>
                        </div>
                    </div>
                    <div class="flex-fill">
                        <div class="fw-semibold"><?= e($n['title']) ?></div>
                        <p class="mb-1 text-muted" style="font-size:13px;"><?= e($n['message']) ?></p>
                        <div class="d-flex align-items-center gap-3">
                            <small class="text-muted"><?= timeAgo($n['created_at']) ?></small>
                            <?php if (!$n['is_read']): ?>
                            <form action="<?= url('notifications/' . $n['id'] . '/read') ?>" method="POST" class="d-inline">
                                <?= csrfField() ?>
                                <button type="submit" class="btn btn-link btn-sm p-0 text-primary">
                                    Mark read
                                </button>
                            </form>
                            <?php else: ?>
                            <small class="text-success"><i class="bi bi-check2"></i> Read</small>
                            <?php endif; ?>
                            <?php if (!empty($n['link'])): ?>
                            <a href="<?= e($n['link']) ?>" class="btn btn-link btn-sm p-0">View</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if (!$n['is_read']): ?>
                    <div class="flex-shrink-0">
                        <span class="badge bg-primary rounded-pill" style="font-size:9px;">New</span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php if ((int)($paginator['last_page'] ?? 1) > 1): ?>
    <div class="card-footer">
        <?= paginationLinks($paginator) ?>
    </div>
    <?php endif; ?>
</div>
