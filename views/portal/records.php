<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 style="font-weight:800;color:var(--portal-text);margin:0;">
        <i class="bi bi-file-medical me-2" style="color:var(--portal-primary);"></i>My Medical Records
    </h4>
</div>

<div class="portal-card">
    <div class="portal-card-body p-0">
        <?php if (empty($paginator['data'])): ?>
        <div class="portal-empty">
            <div class="portal-empty-icon"><i class="bi bi-file-earmark-medical"></i></div>
            <h6>No medical records yet</h6>
            <p>Your medical records will appear here after your consultations.</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table portal-table mb-0">
                <thead>
                    <tr>
                        <th>Record #</th>
                        <th>Doctor</th>
                        <th>Visit Date</th>
                        <th>Diagnosis</th>
                        <th class="text-end">View</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($paginator['data'] as $r): ?>
                <tr>
                    <td>
                        <code style="font-size:11.5px;color:var(--portal-primary);background:var(--portal-primary-light);padding:2px 6px;border-radius:4px;">
                            <?= e($r['record_no']) ?>
                        </code>
                    </td>
                    <td>
                        <div style="font-weight:600;font-size:13px;">Dr. <?= e($r['doctor_name']) ?></div>
                        <div style="font-size:11.5px;color:var(--portal-text-muted);"><?= e($r['specialization'] ?? '') ?></div>
                    </td>
                    <td style="font-size:13px;"><?= formatDate($r['visit_date']) ?></td>
                    <td style="font-size:13px;"><?= e(truncate($r['diagnosis'], 60)) ?></td>
                    <td class="text-end">
                        <a href="<?= BASE_URL ?>/portal/records/<?= $r['id'] ?>"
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
        <div class="portal-card-footer"><?= paginationLinks($paginator) ?></div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
