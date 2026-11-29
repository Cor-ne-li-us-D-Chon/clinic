<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h4 style="font-weight:800;color:var(--portal-text);margin:0;">
        <i class="bi bi-bell me-2" style="color:var(--portal-primary);"></i>Notifications
    </h4>
    <?php if (!empty($paginator['data'])): ?>
    <span style="font-size:12.5px;color:var(--portal-text-muted);">All notifications marked as read on page view</span>
    <?php endif; ?>
</div>

<div class="portal-card">
    <div class="portal-card-body p-0">
        <?php if (empty($paginator['data'])): ?>
        <div class="portal-empty">
            <div class="portal-empty-icon"><i class="bi bi-bell-slash"></i></div>
            <h6>No notifications yet</h6>
            <p>We'll notify you about appointments, updates, and announcements here.</p>
        </div>
        <?php else: ?>
        <?php foreach ($paginator['data'] as $n):
            $iconMap = [
                'appointment_booked'    => ['calendar-check',  '#0ea5e9'],
                'appointment_cancelled' => ['x-circle',        '#ef4444'],
                'appointment_reminder'  => ['alarm',           '#f59e0b'],
                'portal_registration'   => ['person-plus',     '#10b981'],
                'announcement'          => ['megaphone',        '#6366f1'],
            ];
            [$icon, $color] = $iconMap[$n['type']] ?? ['bell', '#0ea5e9'];
        ?>
        <div class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>">
            <div class="notif-icon-wrap" style="background:<?= $color ?>1a;color:<?= $color ?>;">
                <i class="bi bi-<?= e($n['icon'] ?? $icon) ?>"></i>
            </div>
            <div class="flex-fill">
                <?php if (!empty($n['title'])): ?>
                <div style="font-weight:700;font-size:13px;color:var(--portal-text);margin-bottom:2px;">
                    <?= e($n['title']) ?>
                </div>
                <?php endif; ?>
                <div class="notif-msg"><?= e($n['message']) ?></div>
                <div class="notif-time">
                    <i class="bi bi-clock me-1"></i><?= timeAgo($n['created_at']) ?>
                    <?php if (!$n['is_read']): ?>
                    <span style="display:inline-block;width:7px;height:7px;border-radius:50%;
                                 background:var(--portal-primary);margin-left:6px;vertical-align:middle;"></span>
                    <?php endif; ?>
                </div>
            </div>
            <?php if (!empty($n['link']) && $n['link'] !== '#'): ?>
            <a href="<?= e($n['link']) ?>" class="btn-portal-outline flex-shrink-0"
               style="font-size:11.5px;padding:.25rem .65rem;white-space:nowrap;">
                View
            </a>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>

        <?php if (($paginator['last_page'] ?? 1) > 1): ?>
        <div class="portal-card-footer"><?= paginationLinks($paginator) ?></div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
