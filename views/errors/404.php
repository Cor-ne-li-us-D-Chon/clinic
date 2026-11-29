<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 Not Found</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">
<div class="container d-flex flex-column justify-content-center align-items-center min-vh-100 text-center">
    <i class="bi bi-exclamation-triangle text-warning" style="font-size:5rem;"></i>
    <h1 class="display-1 fw-bold text-muted">404</h1>
    <h4 class="mb-3">Page Not Found</h4>
    <p class="text-muted mb-4">The page you're looking for doesn't exist or has been moved.</p>
    <a href="<?= defined('BASE_URL') ? BASE_URL : '/' ?>/dashboard" class="btn btn-primary">
        <i class="bi bi-house me-2"></i>Back to Dashboard
    </a>
</div>
</body>
</html>
