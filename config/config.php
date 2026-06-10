<?php
// ─── Pharmacist Management System — Core Config ──────────────────────────────

// Database
define('PMS_DB_HOST',     'localhost');
define('PMS_DB_USER',     'root');
define('PMS_DB_PASS',     'plus91');
define('PMS_DB_NAME',     'app_pms');           // dedicated PMS database

// Paths
define('PMS_ROOT',        '/var/www/pms/');
define('PMS_URL',         'http://localhost/pms/');
define('PMS_ASSET_URL',   PMS_URL . 'assets/');
define('PMS_UPLOAD_DIR',  PMS_ROOT . 'uploads/');
define('PMS_LOG_DIR',     PMS_ROOT . 'logs/');

// App meta
define('PMS_APP_NAME',    'PharmaFlow');
define('PMS_APP_TAGLINE', 'Pharmacist Management System');
define('PMS_VERSION',     '1.0.0');

// Session
define('PMS_SESSION_NAME',    'pms_session');
define('PMS_SESSION_TIMEOUT', 3600);            // 1 hour

// Security
define('PMS_CSRF_TOKEN_KEY', 'pms_csrf_token');

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Error reporting (disable in production)
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', PMS_LOG_DIR . 'php_errors.log');
