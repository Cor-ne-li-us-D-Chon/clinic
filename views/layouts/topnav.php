<?php
$user       = Session::getUser();
$role       = Session::getUserRole();
$notifCount = 0;
try {
    $notifCount = (int)(Database::selectOne(
        "SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = ? AND is_read = 0",
        [Session::getUserId()]
    )['cnt'] ?? 0);
} catch (Throwable $e) {}
?>
<header class="topnav">

    <!-- Mobile sidebar toggle -->
    <button id="sidebar-open-btn" class="topnav-btn d-lg-none me-1" aria-label="Open menu">
        <i class="bi bi-list"></i>
    </button>

    <!-- Page title + live clock -->
    <div class="topnav-title d-none d-md-block me-auto">
        <h6><?= e($pageTitle ?? 'Dashboard') ?></h6>
        <div id="live-clock" class="topnav-clock"></div>
    </div>

    <!-- Mobile: push actions to right -->
    <div class="ms-auto d-md-none"></div>

    <div class="d-flex align-items-center gap-2">

        <!-- Global Search -->
        <div class="topnav-search d-none d-md-block">
            <div class="search-wrap">
                <i class="bi bi-search"></i>
                <input type="text"
                       id="global-search"
                       placeholder="Search patients, appointments…"
                       autocomplete="off"
                       aria-label="Global search">
            </div>
            <div id="global-search-results" class="global-search-dropdown d-none"></div>
        </div>

        <!-- Notifications -->
        <div class="dropdown">
            <button class="topnav-btn position-relative"
                    data-bs-toggle="dropdown"
                    aria-expanded="false"
                    aria-label="Notifications">
                <i class="bi bi-bell"></i>
                <?php if ($notifCount > 0): ?>
                <span class="topnav-notif-badge"><?= $notifCount > 99 ? '99+' : $notifCount ?></span>
                <?php endif; ?>
            </button>

            <div class="dropdown-menu dropdown-menu-end notification-dropdown">
                <div class="notif-header">
                    <span>Notifications</span>
                    <?php if ($notifCount > 0): ?>
                    <form id="mark-all-form" action="<?= url('notifications/read-all') ?>" method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <button type="submit" class="btn btn-link btn-sm p-0 text-primary fw-semibold"
                                style="font-size:12px;text-decoration:none;">
                            Mark all read
                        </button>
                    </form>
                    <?php endif; ?>
                </div>

                <?php
                try {
                    $notifs = Database::select(
                        "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10",
                        [Session::getUserId()]
                    );
                    if (empty($notifs)):
                ?>
                <div class="text-center py-4" style="color:var(--text-muted);">
                    <i class="bi bi-bell-slash d-block mb-2" style="font-size:1.75rem;opacity:0.4;"></i>
                    <span style="font-size:13px;">No notifications yet</span>
                </div>
                <?php else: foreach ($notifs as $n): ?>
                <a href="<?= e($n['link'] ?? '#') ?>"
                   class="dropdown-item <?= $n['is_read'] ? '' : 'unread' ?>">
                    <div class="notification-icon-wrap">
                        <i class="bi bi-<?= e($n['icon'] ?? 'info-circle') ?>" style="color:var(--primary);"></i>
                    </div>
                    <div class="overflow-hidden flex-fill">
                        <div class="text-wrap" style="font-size:13px;color:var(--text-body);"><?= e($n['message']) ?></div>
                        <small style="color:var(--text-muted);"><?= timeAgo($n['created_at']) ?></small>
                    </div>
                </a>
                <?php endforeach; endif;
                } catch (Throwable $e) {
                    echo '<div class="text-center py-3" style="font-size:12px;color:var(--text-muted);">Unable to load notifications</div>';
                } ?>

                <div class="border-top text-center py-2">
                    <a href="<?= url('notifications') ?>"
                       class="btn btn-link btn-sm fw-semibold"
                       style="font-size:12.5px;text-decoration:none;">
                        View all notifications
                    </a>
                </div>
            </div>
        </div>

        <!-- User Dropdown -->
        <div class="dropdown">
            <button class="topnav-user border-0"
                    data-bs-toggle="dropdown"
                    aria-expanded="false">
                <img src="<?= avatarUrl($user['photo'] ?? null, $user['name'] ?? 'U') ?>"
                     alt="<?= e($user['name'] ?? 'User') ?>"
                     class="topnav-user-avatar">
                <div class="d-none d-md-block text-start">
                    <div class="topnav-user-name"><?= e($user['name'] ?? 'User') ?></div>
                    <div class="topnav-user-role"><?= e($role) ?></div>
                </div>
                <i class="bi bi-chevron-down d-none d-md-inline" style="font-size:0.7rem;color:var(--text-muted);margin-left:2px;"></i>
            </button>

            <ul class="dropdown-menu dropdown-menu-end user-dropdown">
                <li>
                    <div class="dropdown-header px-3 pb-1">
                        <div class="fw-700" style="font-size:13.5px;color:var(--text-heading);"><?= e($user['name'] ?? '') ?></div>
                        <div style="font-size:12px;color:var(--text-muted);"><?= e($user['email'] ?? '') ?></div>
                    </div>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item" href="<?= url('profile') ?>">
                        <i class="bi bi-person-circle"></i> My Profile
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="<?= url('profile') ?>#change-password">
                        <i class="bi bi-shield-lock"></i> Change Password
                    </a>
                </li>
                <?php if ($role === 'admin'): ?>
                <li>
                    <a class="dropdown-item" href="<?= url('admin/settings') ?>">
                        <i class="bi bi-gear"></i> Settings
                    </a>
                </li>
                <?php endif; ?>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form action="<?= url('logout') ?>" method="POST">
                        <?= csrfField() ?>
                        <button type="submit" class="dropdown-item text-danger w-100 border-0 bg-transparent text-start">
                            <i class="bi bi-box-arrow-right"></i> Sign Out
                        </button>
                    </form>
                </li>
            </ul>
        </div>

    </div>
</header>
