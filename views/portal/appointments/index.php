<?php $statuses = ['','pending','approved','completed','cancelled','rejected']; ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 style="font-weight:800;color:var(--portal-text);margin:0;">
        <i class="bi bi-calendar-check me-2" style="color:var(--portal-primary);"></i>My Appointments
    </h4>
    <a href="<?= BASE_URL ?>/portal/appointments/book" class="btn-portal">
        <i class="bi bi-calendar-plus"></i> Book New
    </a>
</div>

<!-- Status filter tabs -->
<div style="display:flex;gap:.35rem;flex-wrap:wrap;margin-bottom:1.25rem;">
    <?php foreach ($statuses as $s): ?>
    <a href="<?= BASE_URL ?>/portal/appointments<?= $s ? '?status='.$s : '' ?>"
       style="padding:.35rem .9rem;border-radius:20px;font-size:12.5px;font-weight:600;text-decoration:none;
              transition:all .15s;border:1.5px solid <?= $status===$s ? 'var(--portal-primary)' : 'var(--portal-border)' ?>;
              background:<?= $status===$s ? 'var(--portal-primary)' : '#fff' ?>;
              color:<?= $status===$s ? '#fff' : 'var(--portal-text-muted)' ?>;">
        <?= $s ? ucfirst($s) : 'All' ?>
    </a>
    <?php endforeach; ?>
</div>

<div class="portal-card">
    <div class="portal-card-body p-0">
        <?php if (empty($paginator['data'])): ?>
        <div class="portal-empty">
            <div class="portal-empty-icon"><i class="bi bi-calendar-x"></i></div>
            <h6>No appointments<?= $status ? ' with status "'.ucfirst($status).'"' : '' ?></h6>
            <p>Ready to see a doctor? Book your first appointment now.</p>
            <a href="<?= BASE_URL ?>/portal/appointments/book" class="btn-portal mt-3" style="display:inline-flex;">
                <i class="bi bi-calendar-plus"></i> Book Appointment
            </a>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table portal-table mb-0">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Doctor</th>
                        <th>Date &amp; Time</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($paginator['data'] as $a): ?>
                <tr>
                    <td>
                        <code style="font-size:11.5px;color:var(--portal-primary);background:var(--portal-primary-light);padding:2px 6px;border-radius:4px;">
                            <?= e($a['reference_no']) ?>
                        </code>
                    </td>
                    <td>
                        <div style="font-weight:600;font-size:13px;">Dr. <?= e($a['doctor_name'] ?? '—') ?></div>
                        <div style="font-size:11.5px;color:var(--portal-text-muted);"><?= e($a['department_name'] ?? $a['specialization'] ?? '') ?></div>
                    </td>
                    <td>
                        <div style="font-size:13px;"><?= formatDate($a['appointment_date']) ?></div>
                        <div style="font-size:11.5px;color:var(--portal-text-muted);"><?= date('h:i A', strtotime($a['appointment_time'])) ?></div>
                    </td>
                    <td style="font-size:12.5px;"><?= ucfirst(str_replace('_',' ',$a['type'])) ?></td>
                    <td>
                        <?php
                        $bc = ['pending'=>'portal-badge-pending','approved'=>'portal-badge-approved',
                               'completed'=>'portal-badge-completed','cancelled'=>'portal-badge-cancelled',
                               'rejected'=>'portal-badge-rejected','no_show'=>'portal-badge-no_show'];
                        ?>
                        <span class="portal-badge <?= $bc[$a['status']] ?? 'portal-badge-pending' ?>">
                            <?= ucfirst(str_replace('_',' ',$a['status'])) ?>
                        </span>
                    </td>
                    <td class="text-end">
                        <a href="<?= BASE_URL ?>/portal/appointments/<?= $a['id'] ?>"
                           class="btn-portal-outline" style="font-size:11.5px;padding:.25rem .65rem;">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (($paginator['last_page'] ?? 1) > 1): ?>
        <div class="portal-card-footer">
            <?= paginationLinks($paginator) ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
