<?php
/**
 * Global Application Constants
 * Clinic Management System
 */

// ─── Paths ────────────────────────────────────────────────────────────────────
define('ROOT_PATH',       dirname(__DIR__));
define('APP_PATH',        ROOT_PATH . '/app');
define('CONFIG_PATH',     ROOT_PATH . '/config');
define('VIEWS_PATH',      ROOT_PATH . '/views');
define('ROUTES_PATH',     ROOT_PATH . '/routes');
define('PUBLIC_PATH',     ROOT_PATH . '/public');
define('UPLOAD_PATH',     PUBLIC_PATH . '/uploads');
define('STORAGE_PATH',    ROOT_PATH . '/storage');
define('LOG_PATH',        ROOT_PATH . '/storage/logs');
define('CACHE_PATH',      ROOT_PATH . '/storage/cache');
define('DATABASE_PATH',   ROOT_PATH . '/database');

// ─── URLs ─────────────────────────────────────────────────────────────────────
define('BASE_URL',        env('APP_URL', 'http://localhost/Clinic-System'));
define('PUBLIC_URL',      BASE_URL . '/public');
define('ASSETS_URL',      PUBLIC_URL . '/assets');
define('UPLOAD_URL',      PUBLIC_URL . '/uploads');

// ─── Roles ────────────────────────────────────────────────────────────────────
define('ROLE_ADMIN',        1);
define('ROLE_RECEPTIONIST', 2);
define('ROLE_DOCTOR',       3);
define('ROLE_PHARMACIST',   4);
define('ROLE_ACCOUNTANT',   5);

// ─── Status Flags ─────────────────────────────────────────────────────────────
define('STATUS_ACTIVE',    'active');
define('STATUS_INACTIVE',  'inactive');
define('STATUS_PENDING',   'pending');
define('STATUS_APPROVED',  'approved');
define('STATUS_REJECTED',  'rejected');
define('STATUS_CANCELLED', 'cancelled');
define('STATUS_COMPLETED', 'completed');
define('STATUS_DELETED',   'deleted');

// ─── Appointment Statuses ─────────────────────────────────────────────────────
define('APPT_PENDING',    'pending');
define('APPT_APPROVED',   'approved');
define('APPT_REJECTED',   'rejected');
define('APPT_CANCELLED',  'cancelled');
define('APPT_COMPLETED',  'completed');
define('APPT_NO_SHOW',    'no_show');

// ─── Payment Statuses ─────────────────────────────────────────────────────────
define('PAYMENT_PAID',    'paid');
define('PAYMENT_PARTIAL', 'partial');
define('PAYMENT_PENDING', 'pending');
define('PAYMENT_WAIVED',  'waived');

// ─── Gender ───────────────────────────────────────────────────────────────────
define('GENDER_MALE',    'male');
define('GENDER_FEMALE',  'female');
define('GENDER_OTHER',   'other');

// ─── Blood Groups ─────────────────────────────────────────────────────────────
define('BLOOD_GROUPS', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Unknown']);

// ─── File Upload ──────────────────────────────────────────────────────────────
define('MAX_UPLOAD_SIZE',  5 * 1024 * 1024); // 5 MB
define('ALLOWED_IMAGES',   ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('ALLOWED_DOCS',     ['pdf', 'doc', 'docx']);

// ─── Pagination ───────────────────────────────────────────────────────────────
define('DEFAULT_PER_PAGE', 15);

// ─── Date / Time ──────────────────────────────────────────────────────────────
define('DATE_FORMAT',      'd/m/Y');
define('DATETIME_FORMAT',  'd/m/Y H:i');
define('DB_DATE_FORMAT',   'Y-m-d');
define('DB_DATETIME_FORMAT', 'Y-m-d H:i:s');

// ─── App Info ─────────────────────────────────────────────────────────────────
define('APP_NAME',    env('APP_NAME',  'Clinic Management System'));
define('APP_VERSION', env('APP_VERSION', '1.0.0'));

// ─── Log Levels ───────────────────────────────────────────────────────────────
if (!defined('LOG_DEBUG'))    define('LOG_DEBUG',   'DEBUG');
if (!defined('LOG_INFO'))     define('LOG_INFO',    'INFO');
if (!defined('LOG_WARNING'))  define('LOG_WARNING', 'WARNING');
if (!defined('LOG_ERROR'))    define('LOG_ERROR',   'ERROR');
if (!defined('LOG_CRITICAL')) define('LOG_CRITICAL','CRITICAL');
