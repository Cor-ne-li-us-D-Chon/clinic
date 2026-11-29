<?php
/**
 * Application Configuration
 * Clinic Management System
 */

// Load environment variables
require_once __DIR__ . '/env.php';

return [
    'name'        => env('APP_NAME', 'Clinic Management System'),
    'short_name'  => env('APP_SHORT_NAME', 'CMS'),
    'version'     => env('APP_VERSION', '1.0.0'),
    'env'         => env('APP_ENV', 'production'),
    'debug'       => env('APP_DEBUG', false),
    'url'         => env('APP_URL', 'http://localhost/Clinic-System'),
    'timezone'    => env('APP_TIMEZONE', 'Africa/Kigali'),
    'locale'      => env('APP_LOCALE', 'en'),
    'key'         => env('APP_KEY', ''),

    // Upload settings
    'upload' => [
        'max_size'           => (int) env('UPLOAD_MAX_SIZE', 5242880),
        'allowed_images'     => explode(',', env('ALLOWED_IMAGE_TYPES', 'jpg,jpeg,png,gif,webp')),
        'allowed_documents'  => explode(',', env('ALLOWED_DOC_TYPES', 'pdf,doc,docx')),
        'path'               => ROOT_PATH . '/public/uploads',
    ],

    // Pagination
    'pagination' => [
        'per_page' => 15,
    ],

    // Security
    'security' => [
        'bcrypt_rounds'      => (int) env('BCRYPT_ROUNDS', 12),
        'max_login_attempts' => (int) env('MAX_LOGIN_ATTEMPTS', 5),
        'lockout_duration'   => (int) env('LOCKOUT_DURATION', 900),
        'csrf_expiry'        => (int) env('CSRF_TOKEN_EXPIRY', 3600),
    ],

    // Node.js API
    'node_server' => [
        'url'    => env('NODE_SERVER_URL', 'http://localhost:3001'),
        'secret' => env('NODE_SERVER_SECRET', ''),
    ],
];
