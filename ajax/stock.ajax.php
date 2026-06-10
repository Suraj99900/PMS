<?php
/**
 * PMS Stock (GRN) AJAX Handler
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/PmsSession.php';
require_once __DIR__ . '/../classes/PmsAuth.php';

header('Content-Type: application/json');
PmsSession::requireLogin();

$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$user   = PmsSession::currentUser();

if (!PmsSession::validateCsrf($input['csrf_token'] ?? '')) {
    echo json_encode(['status' => false, 'message' => 'CSRF error']); exit;
}

if (($input['action'] ?? '') === 'save_stock') {
    $rows = $input['rows'] ?? [];
    if (empty($rows)) {
        echo json_encode(['status' => false, 'message' => 'No rows to save']); exit;
    }

    $vendorId    = $input['vendor_id'] ? (int)$input['vendor_id'] : 'NULL';
    $invoiceNo   = PmsDB::escape($input['invoice_no'] ?? '');
    $purchDate   = PmsDB::escape($input['purchase_date'] ?? date('Y-m-d'));
    $notes       = PmsDB::escape($input['notes'] ?? '');
    $userId      = (int)$user['id'];
    $saved = 0;

    $isUpdate = false;
    foreach ($rows as $row) {
        $medId    = (int)($row['medicine_id'] ?? 0);
        $batch    = PmsDB::escape($row['batch_no'] ?? '');
        $expiry   = PmsDB::escape($row['expiry_date'] ?? '');
        $qty      = (int)($row['quantity'] ?? 0);
        $freeQty  = (int)($row['free_qty'] ?? 0);
        $mrp      = floatval($row['mrp'] ?? 0);
        $purRate  = floatval($row['purchase_rate'] ?? 0);
        $sellRate = floatval($row['selling_rate'] ?? 0);
        $gstPct   = floatval($row['gst_percent'] ?? 0);
        $discPct  = floatval($row['disc_percent'] ?? 0);
        $stockId  = (int)($row['stock_id'] ?? 0);

        if (!$medId || !$batch || !$expiry || $qty < 1) continue;

        if ($stockId > 0) {
            $isUpdate = true;
            PmsDB::query("UPDATE pms_stock SET 
                medicine_id = {$medId},
                batch_no = '{$batch}',
                expiry_date = '{$expiry}',
                quantity = {$qty},
                free_quantity = {$freeQty},
                purchase_rate = {$purRate},
                disc_percent = {$discPct},
                selling_rate = {$sellRate},
                vendor_id = {$vendorId},
                invoice_no = '{$invoiceNo}',
                purchase_date = '{$purchDate}'
                WHERE id = {$stockId}");
        } else {
            PmsDB::query("INSERT INTO pms_stock
                (medicine_id, batch_no, expiry_date, quantity, free_quantity, purchase_rate, disc_percent, selling_rate, vendor_id, invoice_no, purchase_date)
                VALUES ({$medId}, '{$batch}', '{$expiry}', {$qty}, {$freeQty}, {$purRate}, {$discPct}, {$sellRate}, {$vendorId}, '{$invoiceNo}', '{$purchDate}')");
        }

        // Also update medicine selling rate if higher
        if ($sellRate > 0) {
            PmsDB::query("UPDATE pms_medicines SET selling_rate={$sellRate}, gst_percent={$gstPct} WHERE id={$medId}");
        }

        $saved++;
    }

    $actionName = $isUpdate ? 'EDIT_STOCK' : 'ADD_STOCK';
    $msg = $isUpdate ? "Updated {$saved} stock rows." : "Saved {$saved} stock rows.";
    PmsAuth::audit($userId, $actionName, 'inventory', null, "{$msg} Invoice: {$invoiceNo}");
    echo json_encode(['status' => true, 'message' => $msg, 'saved' => $saved]);
    exit;
}

echo json_encode(['status' => false, 'message' => 'Unknown action']);
