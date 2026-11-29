<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Clinic Appointment & Management System">
    <meta name="author" content="University of Lay Adventists of Kigali">
    <meta name="csrf-token" content="<?= csrfToken() ?>">
    <meta name="theme-color" content="#4f46e5">

    <title><?= e($pageTitle ?? 'Dashboard') ?> — <?= e(APP_NAME) ?></title>

    <!-- Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- App CSS -->
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
    <?php if (isset($extraCss)) echo $extraCss; ?>
</head>
<body class="<?= isset($bodyClass) ? e($bodyClass) : '' ?>">

<div class="wrapper d-flex">

    <!-- Sidebar -->
    <?php require VIEWS_PATH . '/layouts/sidebar.php'; ?>

    <!-- Mobile overlay -->
    <div id="sidebar-overlay" class="sidebar-overlay"></div>

    <!-- Main Content -->
    <div class="main-content flex-fill d-flex flex-column">

        <!-- Top Nav -->
        <?php require VIEWS_PATH . '/layouts/topnav.php'; ?>

        <!-- Page Content -->
        <main class="content-area flex-fill">

            <!-- Flash Messages -->
            <?= Flash::render() ?>

            <!-- Validation Errors -->
            <?php
            $valErrors = $_SESSION['_flash']['_validation_errors'] ?? [];
            if (!empty($valErrors)):
            ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                <div>
                    <strong>Please fix the following errors:</strong>
                    <ul class="mb-0 mt-1 ps-3">
                        <?php foreach ($valErrors as $err): ?>
                        <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['_flash']['_validation_errors']); endif; ?>

            <!-- Breadcrumb -->
            <?php if (isset($breadcrumb)): ?>
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item">
                        <a href="<?= url('dashboard') ?>"><i class="bi bi-house-door"></i></a>
                    </li>
                    <?php foreach ($breadcrumb as $label => $link): ?>
                    <?php if ($link): ?>
                        <li class="breadcrumb-item"><a href="<?= e($link) ?>"><?= e($label) ?></a></li>
                    <?php else: ?>
                        <li class="breadcrumb-item active" aria-current="page"><?= e($label) ?></li>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </ol>
            </nav>
            <?php endif; ?>

            <!-- View Content -->
            <?= $content ?>

        </main>

        <!-- Footer -->
        <footer class="content-footer d-flex justify-content-between align-items-center">
            <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &mdash; University of Lay Adventists of Kigali</span>
            <span class="d-none d-md-inline">Version <?= APP_VERSION ?></span>
        </footer>

    </div><!-- /main-content -->
</div><!-- /wrapper -->

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<!-- App JS -->
<script src="<?= asset('js/app.js') ?>"></script>
<?php if (isset($extraJs)) echo $extraJs; ?>

<script>
window.APP = {
    baseUrl:   '<?= BASE_URL ?>',
    csrfToken: '<?= csrfToken() ?>',
    userRole:  '<?= e(Session::getUserRole()) ?>'
};
</script>

</body>
</html>
