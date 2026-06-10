<?php
// pms/index.php — redirect to login or dashboard
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/PmsSession.php';
PmsSession::start();
if (PmsSession::isLoggedIn()) {
    header('Location: ' . PMS_URL . 'dashboard.php');
} else {
    header('Location: ' . PMS_URL . 'login.php');
}
exit;
