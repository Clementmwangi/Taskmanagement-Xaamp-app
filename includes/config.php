<?php
// includes/config.php
// ── Database Configuration ──────────────────────────────────────────────────
// Change these values to match your MySQL setup

define('DB_HOST',     'localhost');
define('DB_USER',     'root');       // Your MySQL username
define('DB_PASS',     '');           // Your MySQL password
define('DB_NAME',     'taskmanager_db');
define('DB_CHARSET',  'utf8mb4');

// ── Session Config ───────────────────────────────────────────────────────────
define('SESSION_LIFETIME', 3600 * 24); // 24 hours
define('APP_NAME',    'TaskFlow');
define('APP_VERSION', '1.0.0');

// ── Error Reporting ──────────────────────────────────────────────────────────
// Set to false in production
define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}
