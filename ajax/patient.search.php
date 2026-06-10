<?php
/**
 * PMS Patient Search AJAX
 * GET ?q=searchterm
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/PmsSession.php';

header('Content-Type: application/json');
PmsSession::requireLogin();

$q = PmsDB::escape(trim($_GET['q'] ?? ''));
if (strlen($q) < 2) {
    echo json_encode([]); exit;
}

$patients = PmsDB::fetchAll("
    SELECT id, uhid, name, age, gender, phone
    FROM pms_patients
    WHERE name LIKE '%{$q}%' OR uhid LIKE '%{$q}%' OR phone LIKE '%{$q}%'
    ORDER BY name LIMIT 10
");

echo json_encode($patients);
