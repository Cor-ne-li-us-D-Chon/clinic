<?php /** @var array $paginator */ /** @var array $filters */ /** @var int $pendingCount */ ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0">
        <i class="bi bi-person-badge me-2 text-primary"></i>Patient Portal Accounts
        <?php if ($pendingCount > 0): ?>
        <span class="badge bg-warning text-dark ms-1"><?= $pendingCount ?> pending</span>
        <?php endif; ?>
    </h4>
    <a href="<?= url('admin/portal-announcements') ?>" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-megaphone me-1"></i>Announcements
    </a>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control"
                           placeholder="Name, email, phone, patient ID…"
                           value="<?= e($filters['search']) ?>">
                </div>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <?php foreach (['pending','active','suspended'] as $s): ?>
                    <option value="<?= $s ?>" <?= $filters['status']===$s ? 'selected':'' ?>>
                        <?= ucfirst($s) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="<?= url('admin/portal-accounts') ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Patient</th>
                        <th>Patient ID</th>
                        <th>Portal Email</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th>Last Login</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($paginator['data'])): ?>
                <tr><td colspan="7" class="text-center text-muted py-5">
                    <i class="bi bi-person-badge fs-2 d-block mb-2 opacity-50"></i>
                    No portal accounts found.
                </td></tr>
                <?php else: foreach ($paginator['data'] as $a): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="<?= avatarUrl($a['photo'] ?? null, $a['patient_name']) ?>"
                                 class="rounded-circle" style="width:34px;height:34px;object-fit:cover;">
                            <div>
                                <div class="fw-semibold"><?= e($a['patient_name']) ?></div>
                                <small class="text-muted"><?= e($a['phone'] ?? '') ?></small>
                            </div>
                        </div>
                    </td>
                    <td><code class="text-primary"><?= e($a['patient_code']) ?></code></td>
                    <td style="font-size:13px;"><?= e($a['email']) ?></td>
                    <td>
                        <?php
                        $sc = ['pending'=>'warning','active'=>'success','suspended'=>'danger'];
                        $si = ['pending'=>'hourglass-split','active'=>'check-circle','suspended'=>'slash-circle'];
                        $s  = $a['status'];
                        ?>
                        <span class="badge bg-<?= $sc[$s]??'secondary' ?>">
                            <i class="bi bi-<?= $si[$s]??'circle' ?> me-1"></i><?= ucfirst($s) ?>
                        </span>
                    </td>
                    <td><small class="text-muted"><?= formatDate($a['created_at']) ?></small></td>
                    <td>
                        <small class="text-muted">
                            <?= $a['last_login_at'] ? timeAgo($a['last_login_at']) : 'Never' ?>
                        </small>
                    </td>
                    <td class="text-end">
                        <div class="d-flex gap-1 justify-content-end flex-wrap">

                            <a href="<?= url('admin/portal-accounts/'.$a['id']) ?>"
                               class="btn btn-outline-info btn-sm" title="View">
                                <i class="bi bi-eye"></i>
                            </a>

                            <?php if ($a['status'] === 'pending'): ?>
                            <form method="POST" action="<?= url('admin/portal-accounts/'.$a['id'].'/approve') ?>" class="d-inline">
                                <?= csrfField() ?>
                                <button type="submit" class="btn btn-success btn-sm" title="Approve">
                                    <i class="bi bi-check-lg"></i> Approve
                                </button>
                            </form>
                            <?php endif; ?>

                            <?php if ($a['status'] === 'active'): ?>
                            <form method="POST" action="<?= url('admin/portal-accounts/'.$a['id'].'/suspend') ?>" class="d-inline">
                                <?= csrfField() ?>
                                <button type="submit" class="btn btn-warning btn-sm"
                                        title="Suspend"
                                        onclick="return confirm('Suspend portal access for <?= e(addslashes($a['patient_name'])) ?>?')">
                                    <i class="bi bi-pause-circle"></i>
                                </button>
                            </form>
                            <?php endif; ?>

                            <?php if ($a['status'] === 'suspended'): ?>
                            <form method="POST" action="<?= url('admin/portal-accounts/'.$a['id'].'/activate') ?>" class="d-inline">
                                <?= csrfField() ?>
                                <button type="submit" class="btn btn-success btn-sm" title="Reactivate">
                                    <i class="bi bi-play-circle"></i>
                                </button>
                            </form>
                            <?php endif; ?>

                            <button class="btn btn-outline-danger btn-sm" title="Delete"
                                    onclick="if(confirm('Delete portal account for <?= e(addslashes($a['patient_name'])) ?>? This cannot be undone.')) document.getElementById('del-pa-<?= $a['id'] ?>').submit();">
                                <i class="bi bi-trash"></i>
                            </button>
                            <form id="del-pa-<?= $a['id'] ?>"
                                  action="<?= url('admin/portal-accounts/'.$a['id']) ?>"
                                  method="POST" class="d-none">
                                <?= csrfField() ?><?= method('DELETE') ?>
                            </form>

                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if (($paginator['last_page'] ?? 1) > 1): ?>
    <div class="card-footer"><?= paginationLinks($paginator) ?></div>
    <?php endif; ?>
</div>
