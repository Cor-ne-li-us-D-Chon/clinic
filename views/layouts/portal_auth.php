<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0ea5e9">
    <title><?= e($pageTitle ?? 'Patient Portal') ?> — <?= e(APP_NAME) ?></title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/portal.css') ?>">
</head>
<body class="portal-body" style="background:#0c1e35;min-height:100vh;display:flex;flex-direction:column;justify-content:center;align-items:center;">

<!-- Subtle dot-grid bg -->
<div style="position:fixed;inset:0;background-image:radial-gradient(rgba(14,165,233,0.08) 1px,transparent 1px);background-size:28px 28px;pointer-events:none;"></div>

<!-- Floating circles -->
<div style="position:fixed;top:-120px;right:-80px;width:400px;height:400px;border-radius:50%;background:radial-gradient(circle,rgba(14,165,233,0.07) 0%,transparent 70%);pointer-events:none;"></div>
<div style="position:fixed;bottom:-80px;left:-80px;width:300px;height:300px;border-radius:50%;background:radial-gradient(circle,rgba(99,102,241,0.07) 0%,transparent 70%);pointer-events:none;"></div>

<div style="position:relative;z-index:1;width:100%;max-width:460px;padding:1.5rem;">

    <!-- Logo -->
    <div class="text-center mb-4">
        <div style="width:54px;height:54px;background:linear-gradient(135deg,#0ea5e9,#2563eb);border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 0.75rem;box-shadow:0 8px 24px rgba(14,165,233,0.4);">
            <i class="bi bi-hospital-fill" style="color:#fff;font-size:1.4rem;"></i>
        </div>
        <div style="font-size:15px;font-weight:700;color:#fff;letter-spacing:-0.01em;"><?= e(APP_NAME) ?></div>
        <div style="font-size:11px;color:rgba(148,163,184,0.7);margin-top:2px;">Patient Portal</div>
    </div>

    <!-- Flash messages -->
    <?= Flash::render() ?>

    <!-- Auth card -->
    <div style="background:#1e3a5f;border:1px solid rgba(14,165,233,0.15);border-radius:20px;box-shadow:0 20px 60px rgba(0,0,0,0.4);overflow:hidden;">
        <div style="height:3px;background:linear-gradient(90deg,#0ea5e9,#2563eb,#6366f1);"></div>
        <div style="padding:2rem 1.75rem;">
            <?= $content ?>
        </div>
    </div>

    <p style="text-align:center;margin-top:1.25rem;font-size:11.5px;color:rgba(148,163,184,0.5);">
        &copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &mdash; Secure Patient Portal
    </p>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
