<?php
/**
 * PMS Doctor Search AJAX
 * GET ?q=searchterm
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/PmsSession.php';

header('Content-Type: application/json');
PmsSession::requireLogin();

$q = PmsDB::escape(trim($_GET['q'] ?? ''));
if (strlen($q) < 1) {
    // Return all active doctors by default
    $doctors = PmsDB::fetchAll("SELECT id, name, specialty, license_no FROM pms_doctors WHERE is_active = 1 ORDER BY name");
} else {
    $doctors = PmsDB::fetchAll("
        SELECT id, name, specialty, license_no
        FROM pms_doctors
        WHERE is_active = 1 AND (name LIKE '%{$q}%' OR specialty LIKE '%{$q}%')
        ORDER BY name LIMIT 10
    ");
}

echo json_encode($doctors);
