<?php
/**
 * PMS Dispense AJAX Handler
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/PmsSession.php';
require_once __DIR__ . '/../classes/PmsAuth.php';

header('Content-Type: application/json');
PmsSession::requireLogin();

$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$user   = PmsSession::currentUser();
$userId = (int)$user['id'];

if (!PmsSession::validateCsrf($input['csrf_token'] ?? '')) {
    echo json_encode(['status' => false, 'message' => 'CSRF error']); exit;
}

$action = $input['action'] ?? 'save';

if ($action === 'return_items') {
    $dispenseId = (int)$input['dispense_id'];
    $returnItems = $input['returns'] ?? [];
    
    if (empty($returnItems)) {
        echo json_encode(['status' => false, 'message' => 'No items selected for return']); exit;
    }
    
    // Start transaction
    PmsDB::query("START TRANSACTION");
    try {
        $dispense = PmsDB::fetchOne("SELECT * FROM pms_dispense WHERE id = {$dispenseId}");
        if (!$dispense) {
            throw new Exception("Dispense record not found");
        }
        
        $refundTotal = 0;
        foreach ($returnItems as $item) {
            $itemId = (int)$item['item_id'];
            $retQty = (int)$item['qty'];
            if ($retQty <= 0) continue;
            
            $origItem = PmsDB::fetchOne("SELECT * FROM pms_dispense_items WHERE id = {$itemId} AND dispense_id = {$dispenseId}");
            if (!$origItem) {
                throw new Exception("Original item not found in this bill");
            }
            
            if ($retQty > $origItem['quantity']) {
                throw new Exception("Return quantity cannot exceed purchased quantity");
            }
            
            // Calculate refund for this item
            $unitRate = floatval($origItem['unit_rate']);
            $discPct = floatval($origItem['discount_pct']);
            $gstPct = floatval($origItem['gst_percent']);
            
            $base = $retQty * $unitRate;
            $discAmt = $base * ($discPct / 100);
            $taxable = $base - $discAmt;
            $taxAmt = $taxable * ($gstPct / 100);
            $itemRefund = $taxable + $taxAmt;
            
            $refundTotal += $itemRefund;
            
            // Put stock back to the original batch
            if ($origItem['stock_id']) {
                PmsDB::query("UPDATE pms_stock SET quantity = quantity + {$retQty} WHERE id = {$origItem['stock_id']}");
            }
            
            // Update original quantity in dispense items
            $newQty = $origItem['quantity'] - $retQty;
            $newBase = $newQty * $unitRate;
            $newDiscAmt = $newBase * ($discPct / 100);
            $newTaxable = $newBase - $newDiscAmt;
            $newTaxAmt = $newTaxable * ($gstPct / 100);
            $newLineTotal = number_format($newTaxable + $newTaxAmt, 4, '.', '');
            
            if ($newQty === 0) {
                PmsDB::query("DELETE FROM pms_dispense_items WHERE id = {$itemId}");
            } else {
                PmsDB::query("UPDATE pms_dispense_items SET quantity = {$newQty}, total = {$newLineTotal} WHERE id = {$itemId}");
            }
        }
        
        // Update pms_dispense totals
        $remItems = PmsDB::fetchAll("SELECT * FROM pms_dispense_items WHERE dispense_id = {$dispenseId}");
        if (empty($remItems)) {
            PmsDB::query("UPDATE pms_dispense SET sub_total=0, discount=0, tax_total=0, grand_total=0, status='cancelled' WHERE id = {$dispenseId}");
        } else {
            $sub = 0; $disc = 0; $gst = 0;
            foreach ($remItems as $rem) {
                $qty = $rem['quantity'];
                $rate = $rem['unit_rate'];
                $d = $qty * $rate * ($rem['discount_pct'] / 100);
                $taxable = ($qty * $rate) - $d;
                $g = $taxable * ($rem['gst_percent'] / 100);
                
                $sub += ($qty * $rate);
                $disc += $d;
                $gst += $g;
            }
            $grand = $sub - $disc + $gst;
            $subE = number_format($sub, 4, '.', '');
            $discE = number_format($disc, 4, '.', '');
            $gstE = number_format($gst, 4, '.', '');
            $grandE = number_format($grand, 4, '.', '');
            
            PmsDB::query("UPDATE pms_dispense 
                SET sub_total={$subE}, discount={$discE}, tax_total={$gstE}, grand_total={$grandE}, status='refunded' 
                WHERE id = {$dispenseId}");
        }
        
        PmsDB::query("COMMIT");
        PmsAuth::audit($userId, 'RETURN_ITEMS', 'dispense', $dispenseId, "Returned items from bill ID {$dispenseId}, Refund Amount: ₹" . number_format($refundTotal, 2));
        echo json_encode(['status' => true, 'message' => 'Refund processed successfully', 'refund_amount' => $refundTotal]);
    } catch (Exception $e) {
        PmsDB::query("ROLLBACK");
        echo json_encode(['status' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// Check save/update action
$items = $input['items'] ?? [];
if (empty($items)) {
    echo json_encode(['status' => false, 'message' => 'No items in bill']); exit;
}

$dispenseId = isset($input['dispense_id']) ? (int)$input['dispense_id'] : 0;
$status = PmsDB::escape($input['status'] ?? 'completed'); // 'pending' (draft) or 'completed' (finalized)

$patId    = $input['patient_id'] ? (int)$input['patient_id'] : 'NULL';
$patName  = PmsDB::escape(trim($input['patient_name'] ?? 'Walk-in'));
$docName  = PmsDB::escape(trim($input['doctor_name'] ?? ''));
$payMode  = PmsDB::escape($input['payment_mode'] ?? 'cash');
$notes    = PmsDB::escape($input['notes'] ?? '');

// Compute totals
$sub = 0; $disc = 0; $gst = 0;
foreach ($items as $item) {
    $qty      = floatval($item['qty']);
    $rate     = floatval($item['rate']);
    $discPct  = floatval($item['disc']);
    $gstPct   = floatval($item['gst']);
    $applyGst = !empty($item['apply_gst']);

    $base     = $qty * $rate;
    $d        = $base * $discPct / 100;
    $taxable  = $base - $d;
    $g        = $applyGst ? ($taxable * $gstPct / 100) : 0;

    $sub  += $base;
    $disc += $d;
    $gst  += $g;
}
$grand = $sub - $disc + $gst;

$subE   = number_format($sub,   4, '.', '');
$discE  = number_format($disc,  4, '.', '');
$gstE   = number_format($gst,   4, '.', '');
$grandE = number_format($grand, 4, '.', '');

PmsDB::query("START TRANSACTION");

try {
    if ($dispenseId > 0) {
        // Updating an existing Draft
        $existing = PmsDB::fetchOne("SELECT * FROM pms_dispense WHERE id = {$dispenseId}");
        if (!$existing) {
            throw new Exception("Bill not found for update");
        }
        if ($existing['status'] === 'completed') {
            throw new Exception("Finalized bills cannot be modified");
        }
        
        // Update bill details
        PmsDB::query("UPDATE pms_dispense SET
            patient_id = {$patId}, patient_name = '{$patName}', doctor_name = '{$docName}',
            sub_total = {$subE}, discount = {$discE}, tax_total = {$gstE}, grand_total = {$grandE},
            payment_mode = '{$payMode}', status = '{$status}', notes = '{$notes}'
            WHERE id = {$dispenseId}");
            
        // Delete old items (since it was just a draft, no inventory deduction occurred yet)
        PmsDB::query("DELETE FROM pms_dispense_items WHERE dispense_id = {$dispenseId}");
        $billNo = $existing['bill_no'];
        
    } else {
        // Generate new bill number
        $last   = PmsDB::fetchOne("SELECT bill_no FROM pms_dispense ORDER BY id DESC LIMIT 1");
        $num    = $last ? intval(substr($last['bill_no'], 4)) + 1 : 1;
        $billNo = 'BILL' . str_pad($num, 6, '0', STR_PAD_LEFT);
        $bnE    = PmsDB::escape($billNo);
        
        PmsDB::query("INSERT INTO pms_dispense
            (bill_no, patient_id, patient_name, doctor_name, sub_total, discount, tax_total, grand_total, payment_mode, notes, status, created_by)
            VALUES ('{$bnE}', {$patId}, '{$patName}', '{$docName}', {$subE}, {$discE}, {$gstE}, {$grandE}, '{$payMode}', '{$notes}', '{$status}', {$userId})");
            
        $dispenseId = PmsDB::lastInsertId();
    }
    
    // Insert items & (if completed) deduct stock
    foreach ($items as $item) {
        $medId    = (int)$item['id'];
        $stockId  = $item['stock_id'] ? (int)$item['stock_id'] : 'NULL';
        $qty      = (int)$item['qty'];
        $rate     = floatval($item['rate']);
        $discPct  = floatval($item['disc']);
        $gstPct   = floatval($item['gst']);
        $applyGst = !empty($item['apply_gst']) ? 1 : 0;
        $batchNo  = PmsDB::escape($item['batch_no'] ?? '');
        $expiry   = PmsDB::escape($item['expiry_date'] ?? '');
        $instr    = PmsDB::escape($item['instr'] ?? '');

        $base      = $qty * $rate;
        $discAmt   = $base * $discPct / 100;
        $taxable   = $base - $discAmt;
        $taxAmt    = $applyGst ? ($taxable * $gstPct / 100) : 0;
        $lineTotal = number_format($taxable + $taxAmt, 4, '.', '');

        PmsDB::query("INSERT INTO pms_dispense_items
            (dispense_id, medicine_id, stock_id, batch_no, expiry_date, quantity, unit_rate, discount_pct, gst_percent, total)
            VALUES ({$dispenseId}, {$medId}, {$stockId}, '{$batchNo}', '{$expiry}', {$qty}, {$rate}, {$discPct}, {$gstPct}, {$lineTotal})");

        // Deduct from stock only if status is completed
        if ($status === 'completed') {
            if ($item['stock_id']) {
                $sId = (int)$item['stock_id'];
                // Check if sufficient stock remains
                $stock = PmsDB::fetchOne("SELECT quantity FROM pms_stock WHERE id={$sId}");
                if (!$stock || $stock['quantity'] < $qty) {
                    throw new Exception("Insufficient stock in batch " . $batchNo);
                }
                PmsDB::query("UPDATE pms_stock SET quantity=quantity-{$qty} WHERE id={$sId}");
            } else {
                $remaining = $qty;
                $stocks = PmsDB::fetchAll("SELECT id, quantity FROM pms_stock WHERE medicine_id={$medId} AND quantity>0 ORDER BY expiry_date ASC");
                foreach ($stocks as $s) {
                    if ($remaining <= 0) break;
                    $deduct = min($remaining, (int)$s['quantity']);
                    PmsDB::query("UPDATE pms_stock SET quantity=quantity-{$deduct} WHERE id={$s['id']}");
                    $remaining -= $deduct;
                }
                if ($remaining > 0) {
                    throw new Exception("Insufficient total stock for medicine ID: " . $medId);
                }
            }
        }
    }
    
    PmsDB::query("COMMIT");
    PmsAuth::audit($userId, $dispenseId > 0 ? 'UPDATE_BILL' : 'CREATE_BILL', 'dispense', $dispenseId, "Bill {$billNo} ₹" . number_format($grand, 2) . " Status: {$status}");
    
    echo json_encode([
        'status'      => true,
        'message'     => 'Bill saved successfully',
        'bill_no'     => $billNo,
        'dispense_id' => $dispenseId,
        'grand_total' => number_format($grand, 2),
    ]);
} catch (Exception $e) {
    PmsDB::query("ROLLBACK");
    echo json_encode(['status' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
