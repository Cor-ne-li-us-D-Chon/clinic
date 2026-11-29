<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Clinic Appointment & Management System">
    <meta name="theme-color" content="#4f46e5">
    <title><?= e($pageTitle ?? 'Login') ?> — <?= e(APP_NAME) ?></title>

    <!-- Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- App + Auth CSS -->
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/auth.css') ?>">
</head>
<body class="auth-body">

<div class="auth-wrapper">

    <!-- ── Left Panel (branding) ─────────────────────────────── -->
    <div class="auth-left d-none d-lg-flex flex-column justify-content-between">
        <!-- Dot-grid overlay -->
        <div class="auth-left-bg"></div>

        <!-- Brand -->
        <div class="auth-brand">
            <div class="auth-brand-icon">
                <i class="bi bi-hospital-fill"></i>
            </div>
            <div>
                <div class="auth-brand-name"><?= e(APP_NAME) ?></div>
                <div class="auth-brand-sub">University of Lay Adventists of Kigali</div>
            </div>
        </div>

        <!-- Tagline -->
        <div class="auth-tagline">
            <h2>Quality Healthcare<br>Management System</h2>
            <p>Manage patient appointments, medical records,<br>pharmacy inventory, and billing — all in one place.</p>
        </div>

        <!-- Feature list -->
        <div class="auth-features">
            <?php
            $features = [
                ['bi-calendar-check-fill', 'Smart Appointment Scheduling'],
                ['bi-file-medical-fill',   'Digital Medical Records'],
                ['bi-capsule-pill',        'Pharmacy Management'],
                ['bi-receipt-cutoff',      'Automated Billing & Payments'],
            ];
            foreach ($features as [$icon, $text]):
            ?>
            <div class="auth-feature-item">
                <div class="auth-feature-icon">
                    <i class="bi <?= $icon ?>"></i>
                </div>
                <span class="auth-feature-text"><?= $text ?></span>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Footer -->
        <div class="auth-footer">
            <small>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &mdash; ULAK Nyanza Campus</small>
            <div style="margin-top:.75rem;">
                <a href="<?= BASE_URL ?>/portal/login"
                   style="display:inline-flex;align-items:center;gap:.5rem;
                          background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.2);
                          border-radius:8px;padding:.45rem .9rem;
                          color:rgba(255,255,255,0.85);font-size:12.5px;font-weight:600;
                          text-decoration:none;transition:background .2s;"
                   onmouseover="this.style.background='rgba(255,255,255,0.18)'"
                   onmouseout="this.style.background='rgba(255,255,255,0.1)'">
                    <i class="bi bi-person-heart"></i>
                    Patient Portal
                </a>
            </div>
        </div>
    </div>

    <!-- ── Right Panel (form) ─────────────────────────────────── -->
    <div class="auth-right flex-fill">

        <!-- Mobile logo (shown when left panel is hidden) -->
        <div class="auth-mobile-logo">
            <div class="auth-mobile-logo-icon">
                <i class="bi bi-hospital-fill"></i>
            </div>
            <div class="auth-mobile-logo-name"><?= e(APP_NAME) ?></div>
        </div>

        <!-- Flash messages -->
        <?= Flash::render() ?>

        <!-- Form content injected here -->
        <?= $content ?>

        <p class="auth-page-footer">
            &copy; <?= date('Y') ?> <?= e(APP_NAME) ?><br>
            <span class="d-lg-none">University of Lay Adventists of Kigali &mdash; Nyanza Campus</span>
        </p>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
