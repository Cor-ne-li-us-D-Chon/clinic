<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Forbidden</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">
<div class="container d-flex flex-column justify-content-center align-items-center min-vh-100 text-center">
    <i class="bi bi-shield-x text-danger" style="font-size:5rem;"></i>
    <h1 class="display-1 fw-bold text-muted">403</h1>
    <h4 class="mb-3">Access Denied</h4>
    <p class="text-muted mb-4">You don't have permission to access this page.</p>
    <a href="<?= defined('BASE_URL') ? BASE_URL : '/' ?>/dashboard" class="btn btn-primary">
        <i class="bi bi-house me-2"></i>Back to Dashboard
    </a>
</div>
</body>
</html>
