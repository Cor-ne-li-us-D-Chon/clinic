<?php
/**
 * Patient Portal Migration Runner
 * Visit once in browser: http://localhost/Clinic-System/database/run_portal_migration.php
 * Delete this file after running successfully.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

// Allow only localhost
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'])) {
    http_response_code(403);
    die('<h2 style="color:red">403 — Localhost only.</h2>');
}

$sqlFile = __DIR__ . '/patient_portal_migration.sql';
if (!file_exists($sqlFile)) {
    die('<h2 style="color:red">Migration file not found.</h2>');
}

// ── Parse SQL line-by-line (handles multi-line CREATE TABLE correctly) ─────
$lines     = file($sqlFile, FILE_IGNORE_NEW_LINES);
$statement = '';
$results   = [];
$errors    = 0;

foreach ($lines as $line) {
    $trimmed = trim($line);

    // Skip blank lines and full-line comments
    if ($trimmed === '' || strncmp($trimmed, '--', 2) === 0) {
        continue;
    }

    // Skip statements we don't want to run (USE, DROP DATABASE, etc.)
    if (preg_match('/^(USE\s|DROP\s+DATABASE|CREATE\s+DATABASE|SET\s+SQL_MODE|SET\s+AUTOCOMMIT|START\s+TRANSACTION|SET\s+time_zone)/i', $trimmed)) {
        continue;
    }

    $statement .= $line . "\n";

    // When line ends with ';' the statement is complete
    if (substr(rtrim($line), -1) === ';') {
        $stmt = trim($statement);
        if (!empty($stmt)) {
            $label = substr(preg_replace('/\s+/', ' ', $stmt), 0, 90);
            try {
                Database::run($stmt);
                $results[] = ['ok', $label];
            } catch (Throwable $e) {
                $msg = $e->getMessage();
                if (stripos($msg, 'already exists') !== false || stripos($msg, 'Duplicate entry') !== false) {
                    $results[] = ['skip', $label . ' — already exists'];
                } else {
                    $results[] = ['error', $label . ' — ' . $msg];
                    $errors++;
                }
            }
        }
        $statement = '';
    }
}

?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Portal Migration</title>
<style>
  body  { font-family: monospace; background:#0f172a; color:#e2e8f0; padding:2rem; }
  h1    { color:#38bdf8; }
  .ok   { color:#34d399; }
  .skip { color:#94a3b8; }
  .error{ color:#f87171; font-weight:bold; }
  pre   { margin:.2rem 0; font-size:12px; white-space:pre-wrap; word-break:break-all; }
  .box  { margin-top:1.5rem; padding:1rem; border-radius:8px; font-size:1rem; }
  .good { background:rgba(16,185,129,.1); border:1px solid #10b981; color:#34d399; }
  .bad  { background:rgba(239,68,68,.1);  border:1px solid #ef4444; color:#f87171; }
  .warn { background:rgba(245,158,11,.1); border:1px solid #f59e0b; color:#fbbf24;
          padding:.75rem 1rem; border-radius:8px; margin-bottom:1rem; }
  a     { color:#38bdf8; }
</style>
</head>
<body>
<h1>🏥 Patient Portal — Database Migration</h1>
<div class="warn">⚠️ <strong>Delete this file after running:</strong> <code>database/run_portal_migration.php</code></div>

<h3>Results:</h3>
<?php foreach ($results as [$status, $msg]): ?>
<pre class="<?= $status ?>">[<?= strtoupper($status) ?>] <?= htmlspecialchars($msg) ?></pre>
<?php endforeach; ?>

<div class="box <?= $errors === 0 ? 'good' : 'bad' ?>">
<?php if ($errors === 0): ?>
  ✅ <strong>Migration complete!</strong> Tables created:<br>
  <ul style="margin:.5rem 0 0 1.2rem;line-height:2;">
    <li><code>patient_accounts</code></li>
    <li><code>patient_notifications</code></li>
    <li><code>portal_announcements</code></li>
  </ul>
  <br>
  <strong>Next steps:</strong><br>
  → <a href="<?= BASE_URL ?>/admin/portal-accounts">Admin → Portal Accounts</a><br>
  → <a href="<?= BASE_URL ?>/portal/register">Patient Portal Registration</a>
<?php else: ?>
  ❌ <strong><?= $errors ?> error(s)</strong> occurred. Check the output above.
<?php endif; ?>
</div>
</body>
</html>
