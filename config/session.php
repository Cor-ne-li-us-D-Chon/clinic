<?php
/**
 * Session Configuration
 * Clinic Management System
 */

return [
    'name'       => env('SESSION_NAME', 'clinic_session'),
    'lifetime'   => (int) env('SESSION_LIFETIME', 120),   // minutes
    'secure'     => (bool) env('SESSION_SECURE', false),
    'httponly'   => (bool) env('SESSION_HTTPONLY', true),
    'samesite'   => 'Lax',
    'path'       => '/',
    'domain'     => '',
    'gc_maxlife' => 7200,
];
