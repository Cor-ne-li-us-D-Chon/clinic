<?php /** @var array $items */ ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0">
        <i class="bi bi-megaphone me-2 text-primary"></i>Portal Announcements
    </h4>
    <a href="<?= url('admin/portal-accounts') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back to Accounts
    </a>
</div>

<div class="row g-3">

    <!-- New announcement form -->
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header fw-semibold">
                <i class="bi bi-plus-circle me-2 text-primary"></i>New Announcement
            </div>
            <div class="card-body">
                <form action="<?= url('admin/portal-announcements/store') ?>" method="POST">
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label class="form-label">Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control"
                               placeholder="e.g. Clinic closed on public holiday"
                               value="<?= e(old('title')) ?>" required>
                        <?= validationError('title') ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Message <span class="text-danger">*</span></label>
                        <textarea name="body" class="form-control" rows="4"
                                  placeholder="Announcement body text…" required><?= e(old('body')) ?></textarea>
                        <?= validationError('body') ?>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label">Type</label>
                            <select name="type" class="form-select">
                                <option value="info">Info (blue)</option>
                                <option value="warning">Warning (yellow)</option>
                                <option value="success">Success (green)</option>
                                <option value="danger">Alert (red)</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Expires At <span class="text-muted">(optional)</span></label>
                            <input type="datetime-local" name="expires_at" class="form-control"
                                   min="<?= date('Y-m-d\TH:i') ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_published"
                                   id="is-published" value="1" checked>
                            <label class="form-check-label" for="is-published">
                                Publish immediately
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-megaphone me-1"></i>Publish Announcement
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Existing announcements -->
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header fw-semibold">
                <i class="bi bi-list-ul me-2 text-primary"></i>All Announcements
                <span class="badge bg-secondary ms-1"><?= count($items) ?></span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($items)): ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-megaphone fs-2 d-block mb-2 opacity-50"></i>
                    No announcements yet. Create your first one.
                </div>
                <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($items as $ann):
                        $tc = ['info'=>'text-info','warning'=>'text-warning','success'=>'text-success','danger'=>'text-danger'];
                        $bc = ['info'=>'info','warning'=>'warning','success'=>'success','danger'=>'danger'];
                        $expired = $ann['expires_at'] && strtotime($ann['expires_at']) < time();
                    ?>
                    <li class="list-group-item px-3 py-2 <?= (!$ann['is_published'] || $expired) ? 'opacity-50' : '' ?>">
                        <div class="d-flex align-items-start gap-2">
                            <span class="badge bg-<?= $bc[$ann['type']] ?? 'secondary' ?> mt-1 flex-shrink-0">
                                <?= ucfirst($ann['type']) ?>
                            </span>
                            <div class="flex-fill overflow-hidden">
                                <div class="fw-semibold text-truncate" style="font-size:13px;">
                                    <?= e($ann['title']) ?>
                                </div>
                                <div class="text-muted text-truncate" style="font-size:12px;">
                                    <?= e(truncate($ann['body'], 80)) ?>
                                </div>
                                <div style="font-size:11px;color:#9ca3af;margin-top:2px;">
                                    By <?= e($ann['created_by_name'] ?? 'System') ?>
                                    &bull; <?= timeAgo($ann['created_at']) ?>
                                    <?php if ($expired): ?>
                                    &bull; <span class="text-danger">Expired</span>
                                    <?php elseif ($ann['expires_at']): ?>
                                    &bull; Expires <?= formatDate($ann['expires_at']) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <form method="POST"
                                  action="<?= url('admin/portal-announcements/'.$ann['id'].'/delete') ?>"
                                  class="flex-shrink-0">
                                <?= csrfField() ?>
                                <button type="submit" class="btn btn-outline-danger btn-sm"
                                        onclick="return confirm('Delete this announcement?')" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>
