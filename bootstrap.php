<?php
/**
 * Application Bootstrap
 * Loads all core components before routing
 */

// ─── Error Reporting ──────────────────────────────────────────────────────────
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// ─── Environment Loader ───────────────────────────────────────────────────────
require_once __DIR__ . '/config/env.php';
loadEnv(__DIR__ . '/.env');

// ─── Constants ────────────────────────────────────────────────────────────────
require_once __DIR__ . '/config/constants.php';

// Set display errors based on environment
if (env('APP_DEBUG', false)) {
    ini_set('display_errors', 1);
}

// ─── Timezone ─────────────────────────────────────────────────────────────────
date_default_timezone_set(env('APP_TIMEZONE', 'Africa/Kigali'));

// ─── Autoloader ───────────────────────────────────────────────────────────────
spl_autoload_register(function (string $class): void {
    // Convert namespace separators to directory separators
    $file = APP_PATH . '/' . str_replace('\\', '/', $class) . '.php';

    // Also try without leading path
    if (!file_exists($file)) {
        $parts = explode('\\', $class);
        $filename = array_pop($parts);

        $searchDirs = [
            APP_PATH . '/controllers',
            APP_PATH . '/models',
            APP_PATH . '/middleware',
            APP_PATH . '/services',
            APP_PATH . '/validation',
            APP_PATH . '/helpers',
        ];

        foreach ($searchDirs as $dir) {
            $path = $dir . '/' . $filename . '.php';
            if (file_exists($path)) {
                require_once $path;
                return;
            }
        }
        return;
    }

    require_once $file;
});

// ─── Core Files (manual load for base classes) ────────────────────────────────
$coreFiles = [
    APP_PATH . '/helpers/functions.php',
    APP_PATH . '/helpers/Str.php',
    APP_PATH . '/helpers/Arr.php',
    APP_PATH . '/helpers/Date.php',
    APP_PATH . '/services/Logger.php',
    APP_PATH . '/services/Session.php',
    APP_PATH . '/services/Database.php',
    APP_PATH . '/services/Csrf.php',
    APP_PATH . '/services/Flash.php',
    APP_PATH . '/services/FileUpload.php',
    APP_PATH . '/services/Mailer.php',
    APP_PATH . '/services/Audit.php',
    APP_PATH . '/validation/Validator.php',
    APP_PATH . '/middleware/AuthMiddleware.php',
    APP_PATH . '/middleware/GuestMiddleware.php',
    APP_PATH . '/middleware/RoleMiddleware.php',
    APP_PATH . '/middleware/CsrfMiddleware.php',
    APP_PATH . '/middleware/RememberMeMiddleware.php',
    APP_PATH . '/middleware/PatientAuthMiddleware.php',
    APP_PATH . '/middleware/PatientGuestMiddleware.php',
    APP_PATH . '/controllers/BaseController.php',
    APP_PATH . '/models/BaseModel.php',
    APP_PATH . '/models/UserModel.php',
    APP_PATH . '/models/PatientModel.php',
    APP_PATH . '/models/DoctorModel.php',
    APP_PATH . '/models/AppointmentModel.php',
    APP_PATH . '/models/MedicalRecordModel.php',
    APP_PATH . '/models/PharmacyModel.php',
    APP_PATH . '/models/BillingModel.php',
    APP_PATH . '/models/PatientAccountModel.php',
    ROUTES_PATH . '/Router.php',
];

foreach ($coreFiles as $file) {
    if (file_exists($file)) {
        require_once $file;
    }
}

// ─── Session Start ────────────────────────────────────────────────────────────
Session::start();

// ─── CSRF Token Initialization ────────────────────────────────────────────────
Csrf::init();

// ─── Remember Me Auto-Login ────────────────────────────────────────────────
if (file_exists(APP_PATH . '/middleware/RememberMeMiddleware.php')) {
    require_once APP_PATH . '/middleware/RememberMeMiddleware.php';
    RememberMeMiddleware::handle();
}

// ─── Portal Remember Me Auto-Login ────────────────────────────────────────
if (!Session::has('portal_account_id') && !empty($_COOKIE['portal_remember'])) {
    try {
        if (Database::tableExists('patient_accounts')) {
            $portalModel   = new PatientAccountModel();
            $portalAccount = $portalModel->findByRememberToken($_COOKIE['portal_remember']);
            if ($portalAccount) {
                if (!hash_equals(
                    hash('sha256', $_COOKIE['portal_remember']),
                    (string)($portalAccount['remember_token'] ?? '')
                )) {
                    $portalModel->setRememberToken((int)$portalAccount['id'], $_COOKIE['portal_remember']);
                }
                Session::set('portal_account_id', $portalAccount['id']);
                Session::set('portal_patient',    $portalAccount);
            } else {
                setcookie('portal_remember', '', time() - 3600, '/', '', false, true);
            }
        }
    } catch (Throwable $e) { /* DB not yet available */ }
}

// ─── Logger Initialization ────────────────────────────────────────────────────
Logger::init(LOG_PATH, env('LOG_LEVEL', 'debug'));

// ─── Custom Error Handler ─────────────────────────────────────────────────────
set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline): bool {
    Logger::error("PHP Error [{$errno}]: {$errstr}", [
        'file' => $errfile,
        'line' => $errline,
    ]);

    if (env('APP_DEBUG', false)) {
        echo "<pre style='color:red'>[Error {$errno}] {$errstr} in {$errfile}:{$errline}</pre>";
    }

    return true;
});

set_exception_handler(function (Throwable $e): void {
    Logger::critical('Unhandled Exception: ' . $e->getMessage(), [
        'file'  => $e->getFile(),
        'line'  => $e->getLine(),
        'trace' => $e->getTraceAsString(),
    ]);

    if (env('APP_DEBUG', false)) {
        echo "<pre style='color:red'>Exception: " . htmlspecialchars($e->getMessage()) . "\n" .
            htmlspecialchars($e->getTraceAsString()) . "</pre>";
    } else {
        http_response_code(500);
        require VIEWS_PATH . '/errors/500.php';
    }
});

register_shutdown_function(function (): void {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        Logger::critical('Fatal Error: ' . $error['message'], [
            'file' => $error['file'],
            'line' => $error['line'],
        ]);
    }
});
