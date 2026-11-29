<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrfToken() ?>">
    <meta name="theme-color" content="#0ea5e9">
    <title><?= e($pageTitle ?? 'Patient Portal') ?> — <?= e(APP_NAME) ?></title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/portal.css') ?>">
    <?php if (isset($extraCss)) echo $extraCss; ?>
</head>
<body class="portal-body">

<?php
$account     = Session::get('portal_patient') ?? [];
$accountId   = (int)($account['id'] ?? 0);
$patientName = $account['name'] ?? 'Patient';
$photo       = $account['photo'] ?? null;
$patientCode = $account['patient_code'] ?? '';
try {
    $unreadCount = $accountId ? (int)(Database::selectOne(
        "SELECT COUNT(*) AS cnt FROM patient_notifications WHERE account_id = ? AND is_read = 0",
        [$accountId]
    )['cnt'] ?? 0) : 0;
} catch (Throwable $e) { $unreadCount = 0; }
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
function portalActive(string $path): string {
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    return str_contains($uri, $path) ? 'active' : '';
}
?>

<div class="portal-wrapper">

    <!-- ── Sidebar ───────────────────────────────────────────── -->
    <nav id="portal-sidebar" class="portal-sidebar">

        <div class="portal-sidebar-brand">
            <div class="portal-sidebar-brand-icon">
                <i class="bi bi-hospital-fill"></i>
            </div>
            <div>
                <div class="portal-sidebar-brand-name"><?= e(APP_NAME) ?></div>
                <div class="portal-sidebar-brand-sub">Patient Portal</div>
            </div>
            <button id="portal-sidebar-close" class="btn btn-link ms-auto p-0 text-secondary d-lg-none">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="portal-sidebar-user">
            <img src="<?= avatarUrl($photo, $patientName) ?>"
                 alt="<?= e($patientName) ?>" class="portal-sidebar-avatar">
            <div class="overflow-hidden">
                <div class="portal-sidebar-uname text-truncate"><?= e($patientName) ?></div>
                <div class="portal-sidebar-urole"><?= e($patientCode) ?></div>
            </div>
        </div>

        <div class="portal-sidebar-nav">
            <ul class="nav flex-column">

                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/portal/dashboard"
                       class="nav-link <?= portalActive('/portal/dashboard') ?>">
                        <i class="bi bi-speedometer2 portal-nav-icon"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/portal/appointments"
                       class="nav-link <?= portalActive('/portal/appointments') ?>">
                        <i class="bi bi-calendar-check portal-nav-icon"></i>
                        <span>My Appointments</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/portal/appointments/book"
                       class="nav-link <?= portalActive('/portal/appointments/book') ?>">
                        <i class="bi bi-calendar-plus portal-nav-icon"></i>
                        <span>Book Appointment</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/portal/records"
                       class="nav-link <?= portalActive('/portal/records') ?>">
                        <i class="bi bi-file-medical portal-nav-icon"></i>
                        <span>Medical Records</span>
                    </a>
                </li>

                <li class="portal-nav-divider"></li>

                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/portal/notifications"
                       class="nav-link <?= portalActive('/portal/notifications') ?>">
                        <i class="bi bi-bell portal-nav-icon"></i>
                        <span>Notifications</span>
                        <?php if ($unreadCount > 0): ?>
                        <span class="portal-nav-badge bg-danger text-white"><?= min($unreadCount, 99) ?></span>
                        <?php endif; ?>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/portal/profile"
                       class="nav-link <?= portalActive('/portal/profile') ?>">
                        <i class="bi bi-person-circle portal-nav-icon"></i>
                        <span>My Profile</span>
                    </a>
                </li>

            </ul>
        </div>

        <div class="portal-sidebar-footer">
            <form action="<?= BASE_URL ?>/portal/logout" method="POST">
                <?= csrfField() ?>
                <button type="submit" class="nav-link w-100 text-start border-0 bg-transparent">
                    <i class="bi bi-box-arrow-right portal-nav-icon"></i>
                    <span>Sign Out</span>
                </button>
            </form>
        </div>
    </nav>

    <!-- Mobile overlay -->
    <div id="portal-overlay" class="portal-sidebar-overlay"></div>

    <!-- ── Main ──────────────────────────────────────────────── -->
    <div class="portal-main">

        <!-- Top nav -->
        <header class="portal-topnav">
            <button id="portal-sidebar-open" class="portal-topnav-btn d-lg-none me-1">
                <i class="bi bi-list"></i>
            </button>

            <div class="portal-topnav-title d-none d-md-block me-auto">
                <h6><?= e($pageTitle ?? 'Dashboard') ?></h6>
                <div id="portal-clock" class="portal-topnav-clock"></div>
            </div>

            <div class="ms-auto d-md-none"></div>
            <div class="d-flex align-items-center gap-2">

                <a href="<?= BASE_URL ?>/portal/notifications"
                   class="portal-topnav-btn position-relative text-decoration-none">
                    <i class="bi bi-bell"></i>
                    <?php if ($unreadCount > 0): ?>
                    <span class="portal-notif-badge"><?= min($unreadCount, 99) ?></span>
                    <?php endif; ?>
                </a>

                <div class="dropdown">
                    <button class="portal-topnav-user border-0" data-bs-toggle="dropdown">
                        <img src="<?= avatarUrl($photo, $patientName) ?>"
                             alt="<?= e($patientName) ?>" class="portal-topnav-avatar">
                        <div class="d-none d-md-block text-start">
                            <div class="portal-topnav-uname"><?= e($patientName) ?></div>
                            <div class="portal-topnav-urole">Patient</div>
                        </div>
                        <i class="bi bi-chevron-down d-none d-md-inline" style="font-size:.7rem;color:var(--portal-text-muted);margin-left:2px;"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow" style="min-width:190px;border-radius:12px;padding:.5rem;">
                        <li>
                            <div class="px-3 py-2">
                                <div style="font-weight:700;font-size:13px;"><?= e($patientName) ?></div>
                                <div style="font-size:11px;color:var(--portal-text-muted);"><?= e($patientCode) ?></div>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/portal/profile"><i class="bi bi-person me-2"></i>My Profile</a></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/portal/profile#change-password"><i class="bi bi-shield-lock me-2"></i>Change Password</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="<?= BASE_URL ?>/portal/logout" method="POST" class="d-inline w-100">
                                <?= csrfField() ?>
                                <button type="submit" class="dropdown-item text-danger w-100 text-start border-0 bg-transparent">
                                    <i class="bi bi-box-arrow-right me-2"></i>Sign Out
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>

            </div>
        </header>

        <!-- Page content -->
        <main class="portal-content flex-fill">
            <?= Flash::render() ?>

            <?php if (isset($breadcrumb)): ?>
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb mb-0" style="font-size:12.5px;">
                    <li class="breadcrumb-item">
                        <a href="<?= BASE_URL ?>/portal/dashboard" style="color:var(--portal-primary);">
                            <i class="bi bi-house-door"></i>
                        </a>
                    </li>
                    <?php foreach ($breadcrumb as $label => $link): ?>
                    <?php if ($link): ?>
                        <li class="breadcrumb-item"><a href="<?= e($link) ?>" style="color:var(--portal-primary);"><?= e($label) ?></a></li>
                    <?php else: ?>
                        <li class="breadcrumb-item active"><?= e($label) ?></li>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </ol>
            </nav>
            <?php endif; ?>

            <?= $content ?>
        </main>

        <footer class="portal-footer d-flex justify-content-between align-items-center">
            <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &mdash; Patient Portal</span>
            <span class="d-none d-md-inline" style="font-size:11px;">v<?= APP_VERSION ?></span>
        </footer>
    </div><!-- /portal-main -->

</div><!-- /portal-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
window.PORTAL = {
    baseUrl:   '<?= BASE_URL ?>',
    csrfToken: '<?= csrfToken() ?>'
};
</script>
<script src="<?= asset('js/portal.js') ?>"></script>
<?php if (isset($extraJs)) echo $extraJs; ?>
</body>
</html>
