<?php
/**
 * Application Entry Point
 * Clinic Management System
 * University of Lay Adventists of Kigali – Nyanza Campus
 */

// ─── Bootstrap ────────────────────────────────────────────────────────────────
require_once __DIR__ . '/bootstrap.php';

// ─── Route Dispatcher ─────────────────────────────────────────────────────────
$router = require_once ROUTES_PATH . '/web.php';
$router->dispatch();
