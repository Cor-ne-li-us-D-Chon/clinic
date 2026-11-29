<?php /** @var array $paginator */ /** @var array $roles */ /** @var array $filters */ ?>

<div class="page-header">
    <h4><i class="bi bi-people-fill me-2 text-primary"></i>User Management</h4>
    <a href="<?= url('admin/users/create') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-person-plus me-1"></i>Add User
    </a>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control form-control-sm"
                       placeholder="Search name, email, phone…"
                       value="<?= e($filters['search']) ?>">
            </div>
            <div class="col-md-3">
                <select name="role_id" class="form-select form-select-sm">
                    <option value="">All Roles</option>
                    <?php foreach ($roles as $r): ?>
                    <option value="<?= $r['id'] ?>" <?= $filters['role_id'] == $r['id'] ? 'selected' : '' ?>>
                        <?= e($r['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="active"   <?= $filters['status'] === 'active'   ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                <a href="<?= url('admin/users') ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Users Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Users
            <span class="badge bg-secondary ms-1"><?= number_format($paginator['total']) ?></span>
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Role</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Created</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($paginator['data'])): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            <i class="bi bi-people fs-3 d-block mb-2"></i>No users found.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($paginator['data'] as $user): ?>
                    <tr>
                        <td class="text-muted"><?= $user['id'] ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="<?= avatarUrl($user['photo'] ?? null, $user['name']) ?>"
                                     alt="" class="rounded-circle"
                                     style="width:34px;height:34px;object-fit:cover;">
                                <div>
                                    <div class="fw-semibold"><?= e($user['name']) ?></div>
                                    <small class="text-muted"><?= e($user['email']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge bg-primary bg-opacity-10 text-primary fw-normal"><?= e($user['role_name']) ?></span></td>
                        <td><?= e($user['phone'] ?? '—') ?></td>
                        <td>
                            <button class="btn btn-sm btn-link p-0 toggle-status"
                                    data-id="<?= $user['id'] ?>"
                                    data-status="<?= $user['status'] ?>"
                                    <?= $user['id'] == authId() ? 'disabled title="Cannot change own status"' : '' ?>>
                                <?= statusBadge($user['status']) ?>
                            </button>
                        </td>
                        <td><small class="text-muted"><?= $user['last_login_at'] ? timeAgo($user['last_login_at']) : 'Never' ?></small></td>
                        <td><small class="text-muted"><?= formatDate($user['created_at']) ?></small></td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= url('admin/users/' . $user['id'] . '/edit') ?>"
                                   class="btn btn-outline-primary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <?php if ($user['id'] != authId()): ?>
                                <button type="button"
                                        class="btn btn-outline-danger delete-btn"
                                        data-id="<?= $user['id'] ?>"
                                        data-name="<?= e($user['name']) ?>"
                                        title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                            <!-- Delete form -->
                            <form id="delete-user-<?= $user['id'] ?>"
                                  action="<?= url('admin/users/' . $user['id']) ?>" method="POST" class="d-none">
                                <?= csrfField() ?>
                                <?= method('DELETE') ?>
                            </form>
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

<script>
// Toggle status via AJAX
document.querySelectorAll('.toggle-status').forEach(btn => {
    btn.addEventListener('click', async function () {
        const id = this.dataset.id;
        try {
            const res = await fetch(`${APP.baseUrl}/admin/users/${id}/toggle`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': APP.csrfToken, 'Content-Type': 'application/json' }
            });
            const data = await res.json();
            if (data.success) location.reload();
        } catch (e) {
            showToast('Failed to update status.', 'error');
        }
    });
});

// Delete confirmation
document.querySelectorAll('.delete-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        const name = this.dataset.name;
        const id   = this.dataset.id;
        if (confirm(`Delete user "${name}"? This action cannot be undone.`)) {
            document.getElementById('delete-user-' + id).submit();
        }
    });
});
</script>
