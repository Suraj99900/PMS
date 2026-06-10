<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/PmsSession.php';
require_once __DIR__ . '/classes/PmsAuth.php';
PmsSession::start();
$user = PmsSession::currentUser();
if ($user['id']) {
    PmsAuth::audit((int)$user['id'], 'LOGOUT', 'auth', (int)$user['id'], 'User logged out');
}
PmsSession::destroy();
header('Location: ' . PMS_URL . 'login.php');
exit;
