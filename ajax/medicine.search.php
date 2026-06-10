<?php
/**
 * PMS Medicine + Batch Search AJAX
 * GET ?q=name  -> list medicines
 * GET ?medicine_id=X -> list batches for that medicine
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/PmsSession.php';

header('Content-Type: application/json');
PmsSession::requireLogin();

// Batch list for a medicine
if (!empty($_GET['medicine_id'])) {
    $mid = (int)$_GET['medicine_id'];
    $batches = PmsDB::fetchAll("
        SELECT id as stock_id, batch_no, expiry_date, quantity,
               purchase_rate, selling_rate
        FROM pms_stock
        WHERE medicine_id = {$mid} AND quantity > 0
        ORDER BY expiry_date ASC
    ");
    echo json_encode($batches); exit;
}

// Medicine search
$q = PmsDB::escape(trim($_GET['q'] ?? ''));
if (strlen($q) < 1) {
    echo json_encode([]); exit;
}

$meds = PmsDB::fetchAll("
    SELECT m.id, m.name, m.generic_name, m.dosage_form, m.strength,
           m.unit, m.selling_rate, m.gst_percent, m.hsn_code,
           COALESCE(s.total_qty, 0) as stock
    FROM pms_medicines m
    LEFT JOIN (
        SELECT medicine_id, SUM(quantity) total_qty
        FROM pms_stock WHERE quantity > 0
        GROUP BY medicine_id
    ) s ON m.id = s.medicine_id
    WHERE m.is_active = 1
      AND (m.name LIKE '%{$q}%' OR m.generic_name LIKE '%{$q}%')
    ORDER BY m.name LIMIT 15
");

echo json_encode($meds);
