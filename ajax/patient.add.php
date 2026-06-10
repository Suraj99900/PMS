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

$name    = PmsDB::escape(trim($input['name'] ?? ''));
$age     = (int)($input['age'] ?? 0);
$gender  = PmsDB::escape($input['gender'] ?? 'M');
$phone   = PmsDB::escape(trim($input['phone'] ?? ''));

if (empty($name)) {
    echo json_encode(['status' => false, 'message' => 'Patient name is required']);
    exit;
}

$last = PmsDB::fetchOne("SELECT uhid FROM pms_patients ORDER BY id DESC LIMIT 1");
$num  = $last ? intval(substr($last['uhid'], 10)) + 1 : 1;
$uhid = 'UHID-' . date('Y') . '-' . str_pad($num, 4, '0', STR_PAD_LEFT);

try {
    PmsDB::query("INSERT INTO pms_patients (uhid, name, age, gender, phone) VALUES ('{$uhid}', '{$name}', {$age}, '{$gender}', '{$phone}')");
    $id = PmsDB::lastInsertId();
    echo json_encode([
        'status' => true, 
        'data' => [
            'id' => $id,
            'uhid' => $uhid,
            'name' => $name,
            'age' => $age,
            'gender' => $gender,
            'phone' => $phone
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(['status' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
