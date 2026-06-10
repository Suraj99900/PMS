<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/PmsSession.php';

PmsSession::requireLogin();

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

if (!PmsSession::validateCsrf($input['csrf_token'] ?? '')) {
    echo json_encode(['status' => false, 'message' => 'CSRF validation failed']);
    exit;
}

$name      = PmsDB::escape(trim($input['name'] ?? ''));
$specialty = PmsDB::escape(trim($input['specialty'] ?? ''));
$phone     = PmsDB::escape(trim($input['phone'] ?? ''));

if (empty($name)) {
    echo json_encode(['status' => false, 'message' => 'Doctor name is required']);
    exit;
}

try {
    PmsDB::query("INSERT INTO pms_doctors (name, specialty, phone) VALUES ('{$name}', '{$specialty}', '{$phone}')");
    $id = PmsDB::lastInsertId();
    echo json_encode([
        'status' => true, 
        'data' => [
            'id' => $id,
            'name' => $name,
            'specialty' => $specialty,
            'phone' => $phone
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(['status' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
