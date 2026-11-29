<?php /** @var array $paginator */ /** @var array $users */ /** @var array $modules */ /** @var array $actions */ /** @var array $filters */ ?>

<div class="page-header">
    <h4><i class="bi bi-shield-check me-2 text-primary"></i>Audit Logs</h4>
    <span class="badge bg-secondary"><?= number_format($paginator['total']) ?> entries</span>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-2">
                <select name="user_id" class="form-select form-select-sm">
                    <option value="">All Users</option>
                    <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= $filters['user_id'] == $u['id'] ? 'selected' : '' ?>>
                        <?= e($u['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="module" class="form-select form-select-sm">
                    <option value="">All Modules</option>
                    <?php foreach ($modules as $m): ?>
                    <option value="<?= e($m['module']) ?>" <?= $filters['module'] === $m['module'] ? 'selected' : '' ?>>
                        <?= e(ucfirst($m['module'])) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="action" class="form-select form-select-sm">
                    <option value="">All Actions</option>
                    <?php foreach ($actions as $a): ?>
                    <option value="<?= e($a['action']) ?>" <?= $filters['action'] === $a['action'] ? 'selected' : '' ?>>
                        <?= e(ucfirst(str_replace('_', ' ', $a['action']))) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="date_from" class="form-control form-control-sm"
                       value="<?= e($filters['date_from']) ?>" placeholder="From">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_to" class="form-control form-control-sm"
                       value="<?= e($filters['date_to']) ?>" placeholder="To">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill">Filter</button>
                <a href="<?= url('admin/audit-logs') ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Logs Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Module</th>
                        <th>Record ID</th>
                        <th>IP Address</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($paginator['data'])): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No audit logs found.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($paginator['data'] as $log): ?>
                    <?php
                    $actionColors = [
                        'login'   => 'success', 'logout'  => 'secondary',
                        'created' => 'primary',  'updated' => 'warning',
                        'deleted' => 'danger',   'failed_login' => 'danger',
                    ];
                    $actionColor = $actionColors[$log['action']] ?? 'secondary';
                    ?>
                    <tr>
                        <td style="white-space:nowrap">
                            <small><?= formatDateTime($log['created_at']) ?></small>
                        </td>
                        <td>
                            <?php if ($log['user_name']): ?>
                            <small class="fw-semibold"><?= e($log['user_name']) ?></small>
                            <?php else: ?>
                            <small class="text-muted">System</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-<?= $actionColor ?> bg-opacity-15 text-<?= $actionColor ?> fw-semibold">
                                <?= e(str_replace('_', ' ', ucfirst($log['action']))) ?>
                            </span>
                        </td>
                        <td><span class="badge bg-light text-dark border"><?= e(ucfirst($log['module'])) ?></span></td>
                        <td><small class="text-muted"><?= $log['record_id'] ?? '—' ?></small></td>
                        <td><small class="text-muted font-monospace"><?= e($log['ip_address'] ?? '—') ?></small></td>
                        <td>
                            <?php if ($log['details'] && $log['details'] !== 'null'): ?>
                            <button class="btn btn-link btn-sm p-0 text-primary" type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#detail-<?= $log['id'] ?>">
                                <i class="bi bi-eye"></i>
                            </button>
                            <div class="collapse" id="detail-<?= $log['id'] ?>">
                                <pre class="bg-light rounded p-2 mt-1" style="font-size:11px;max-width:300px;overflow:auto;"><?= e(json_encode(json_decode($log['details'], true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                            </div>
                            <?php else: ?>
                            <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ((int)($paginator['last_page'] ?? 1) > 1): ?>
    <div class="card-footer"><?= paginationLinks($paginator) ?></div>
    <?php endif; ?>
</div>
