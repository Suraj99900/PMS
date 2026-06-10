<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';

$pageTitle = 'View Bill Details';
$activeNav = 'dispense';

$dispenseId = isset($_GET['iDispenseID']) ? (int)$_GET['iDispenseID'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);

if ($dispenseId <= 0) {
    header("Location: " . PMS_URL . "modules/dispense/list.php");
    exit;
}

// Fetch dispense record
$bill = PmsDB::fetchOne("SELECT d.*, u.name as pharmacist 
    FROM pms_dispense d 
    LEFT JOIN pms_users u ON d.created_by=u.id 
    WHERE d.id = {$dispenseId}");

if (!$bill) {
    echo "<h3>Bill not found.</h3>";
    exit;
}

// Fetch items
$items = PmsDB::fetchAll("SELECT di.*, m.name, m.generic_name, m.dosage_form, m.strength, m.hsn_code, m.unit
    FROM pms_dispense_items di
    JOIN pms_medicines m ON di.medicine_id = m.id
    WHERE di.dispense_id = {$dispenseId}");

// Handle Postbacks (e.g. updating payment mode, finalize draft, cancel)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    if ($action === 'update_payment') {
        $newMode = PmsDB::escape($_POST['payment_mode']);
        PmsDB::query("UPDATE pms_dispense SET payment_mode = '{$newMode}' WHERE id = {$dispenseId}");
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit;
    }
    if ($action === 'finalize_draft') {
        // Run stock deduction inside transaction
        PmsDB::query("START TRANSACTION");
        try {
            // Check stock first
            foreach ($items as $item) {
                $medId   = (int)$item['medicine_id'];
                $stockId = $item['stock_id'] ? (int)$item['stock_id'] : 0;
                $qty     = (int)$item['quantity'];
                
                if ($stockId > 0) {
                    $stock = PmsDB::fetchOne("SELECT quantity FROM pms_stock WHERE id = {$stockId}");
                    if (!$stock || $stock['quantity'] < $qty) {
                        throw new Exception("Insufficient stock in batch " . $item['batch_no']);
                    }
                    PmsDB::query("UPDATE pms_stock SET quantity = quantity - {$qty} WHERE id = {$stockId}");
                } else {
                    $remaining = $qty;
                    $stocks = PmsDB::fetchAll("SELECT id, quantity FROM pms_stock WHERE medicine_id = {$medId} AND quantity > 0 ORDER BY expiry_date ASC");
                    foreach ($stocks as $s) {
                        if ($remaining <= 0) break;
                        $deduct = min($remaining, (int)$s['quantity']);
                        PmsDB::query("UPDATE pms_stock SET quantity = quantity - {$deduct} WHERE id = {$s['id']}");
                        $remaining -= $deduct;
                    }
                    if ($remaining > 0) {
                        throw new Exception("Insufficient total stock for medicine: " . $item['name']);
                    }
                }
            }
            
            // Update status
            PmsDB::query("UPDATE pms_dispense SET status = 'completed' WHERE id = {$dispenseId}");
            PmsDB::query("COMMIT");
            header("Location: " . $_SERVER['REQUEST_URI']);
            exit;
        } catch (Exception $e) {
            PmsDB::query("ROLLBACK");
            $errorMsg = $e->getMessage();
        }
    }
    if ($action === 'return_item') {
        $itemId = (int)$_POST['item_id'];
        $returnQty = (int)$_POST['return_qty'];
        
        $item = PmsDB::fetchOne("SELECT * FROM pms_dispense_items WHERE id = {$itemId} AND dispense_id = {$dispenseId}");
        if ($item) {
            $allowedToReturn = $item['quantity'] - $item['returned_qty'];
            if ($returnQty > 0 && $returnQty <= $allowedToReturn) {
                // Update returned qty
                PmsDB::query("UPDATE pms_dispense_items SET returned_qty = returned_qty + {$returnQty} WHERE id = {$itemId}");
                
                // Add back to stock
                if ($item['stock_id']) {
                    PmsDB::query("UPDATE pms_stock SET quantity = quantity + {$returnQty} WHERE id = {$item['stock_id']}");
                }
                
                // Calculate prorated return amount
                $base = $returnQty * $item['unit_rate'];
                $discAmt = $base * $item['discount_pct'] / 100;
                $taxable = $base - $discAmt;
                $taxAmt = $taxable * $item['gst_percent'] / 100;
                $refundTotal = $taxable + $taxAmt;
                
                // Deduct from pms_dispense
                PmsDB::query("UPDATE pms_dispense SET 
                    sub_total = GREATEST(0, sub_total - {$base}),
                    discount = GREATEST(0, discount - {$discAmt}),
                    tax_total = GREATEST(0, tax_total - {$taxAmt}),
                    grand_total = GREATEST(0, grand_total - {$refundTotal})
                    WHERE id = {$dispenseId}");
                
                header("Location: " . $_SERVER['REQUEST_URI']);
                exit;
            }
        }
    }
}

require_once __DIR__ . '/../../includes/layout.header.php';
?>
<style>
.bill-card {background: #fff; border: 1px solid var(--border); border-radius: var(--r-lg); box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 20px;}
.bill-card-header {background: var(--bg); padding: 16px 24px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;}
.bill-card-body {padding: 24px;}
.detail-grid {display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; margin-bottom: 24px;}
.detail-item {font-size: 0.85rem;}
.detail-item label {display: block; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: var(--text-secondary); margin-bottom: 4px; letter-spacing: 0.04em;}
.detail-item span {font-weight: 600; color: var(--text-primary);}
.calc-table {width: 100%; border-collapse: collapse; margin-top: 15px;}
.calc-table th {background: var(--primary); color: #fff; padding: 10px; font-size: 0.78rem; text-align: left;}
.calc-table td {padding: 12px 10px; border-bottom: 1px solid var(--border); font-size: 0.82rem;}
.summary-container {display: flex; justify-content: flex-end; margin-top: 20px;}
.summary-card {width: 320px; background: var(--bg); border: 1px solid var(--border); border-radius: var(--r); padding: 16px;}
.summary-row {display: flex; justify-content: space-between; font-size: 0.84rem; padding: 5px 0;}
.summary-row.grand {font-size: 1.05rem; font-weight: 800; color: var(--primary); border-top: 1px solid var(--border); margin-top: 8px; padding-top: 10px;}
.badge-status {padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase;}
.badge-status.pending {background: #fef3c7; color: #d97706;}
.badge-status.completed {background: #d1fae5; color: #059669;}
.badge-status.cancelled {background: #fee2e2; color: #dc2626;}
.badge-status.refunded {background: #e0f2fe; color: #0284c7;}

/* Print styles */
@media print {
    body * { display: none !important; }
    .print-receipt-only, .print-receipt-only * { display: block !important; }
    .print-receipt-only { position: absolute; left: 0; top: 0; width: 100%; max-width: 800px; padding: 20px; font-family: monospace; font-size: 12px; }
    .print-header { text-align: center; margin-bottom: 20px; border-bottom: 1px dashed #000; padding-bottom: 10px; }
    .print-grid { display: flex; justify-content: space-between; margin-bottom: 15px; }
    .print-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    .print-table th, .print-table td { border-bottom: 1px dashed #000; padding: 6px 4px; text-align: left; }
    .print-totals { float: right; width: 250px; margin-top: 15px; }
    .print-totals div { display: flex; justify-content: space-between; padding: 2px 0; }
    .no-print { display: none !important; }
}
</style>

<?php if (isset($errorMsg)): ?>
<div class="alert alert-danger" style="margin-bottom: 15px; background: #fee2e2; color: #b91c1c; padding: 12px 18px; border-radius: var(--r); border: 1px solid #fca5a5;">
    <strong>Error finalizing:</strong> <?= htmlspecialchars($errorMsg) ?>
</div>
<?php endif; ?>

<div class="no-print" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
    <a href="<?= PMS_URL ?>modules/dispense/list.php" class="btn btn-secondary btn-sm">← Back to Bills List</a>
    <div style="display: flex; gap: 10px;">
        <button class="btn btn-secondary btn-sm" onclick="window.print()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Thermal Receipt
        </button>
        <a href="<?= PMS_URL ?>modules/dispense/print_bill.php?id=<?= $bill['id'] ?>" target="_blank" class="btn btn-primary btn-sm">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
            A4 Bill (PDF)
        </a>
        <?php if ($bill['status'] === 'pending'): ?>
            <a href="<?= PMS_URL ?>modules/dispense/index.php?id=<?= $bill['id'] ?>" class="btn btn-secondary btn-sm">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4z"/></svg>
                Edit Draft
            </a>
            <form method="POST" style="margin: 0;" onsubmit="return confirm('Are you sure you want to finalize and deduct stock?');">
                <input type="hidden" name="action" value="finalize_draft">
                <button type="submit" class="btn btn-primary btn-sm">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                    Confirm &amp; Dispense
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="bill-card no-print">
    <div class="bill-card-header">
        <div>
            <h3 style="margin: 0; font-size: 1.1rem; font-weight: 700; color: var(--primary);">Bill #<?= htmlspecialchars($bill['bill_no']) ?></h3>
            <span style="font-size: 0.78rem; color: var(--text-secondary);"><?= date('d M Y, h:i A', strtotime($bill['created_at'])) ?></span>
        </div>
        <div>
            <span class="badge-status <?= $bill['status'] ?>"><?= ucfirst($bill['status']) ?></span>
        </div>
    </div>
    
    <div class="bill-card-body">
        <div class="detail-grid">
            <div class="detail-item">
                <label>Patient Name</label>
                <span><?= htmlspecialchars($bill['patient_name'] ?: 'Walk-in') ?></span>
            </div>
            <div class="detail-item">
                <label>Patient ID (UHID)</label>
                <span><?= $bill['patient_id'] ? 'UHID' . str_pad($bill['patient_id'], 6, '0', STR_PAD_LEFT) : 'Walk-in Patient' ?></span>
            </div>
            <div class="detail-item">
                <label>Prescribing Doctor</label>
                <span><?= htmlspecialchars($bill['doctor_name'] ?: 'Self / Walk-in') ?></span>
            </div>
            <div class="detail-item">
                <label>Pharmacist</label>
                <span><?= htmlspecialchars($bill['pharmacist'] ?? 'System') ?></span>
            </div>
            <div class="detail-item">
                <label>Payment Mode</label>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="text-transform: uppercase; font-weight: 700;"><?= htmlspecialchars($bill['payment_mode']) ?></span>
                    
                    <!-- Form to update payment mode if not paid/change needed -->
                    <form method="POST" style="margin: 0; display: inline-flex; align-items: center; gap: 4px;">
                        <input type="hidden" name="action" value="update_payment">
                        <select name="payment_mode" onchange="this.form.submit()" style="padding: 2px 4px; font-size: 0.75rem; border-radius: 4px; border: 1px solid var(--border);">
                            <option value="cash" <?= $bill['payment_mode'] == 'cash' ? 'selected' : '' ?>>Cash</option>
                            <option value="card" <?= $bill['payment_mode'] == 'card' ? 'selected' : '' ?>>Card</option>
                            <option value="upi" <?= $bill['payment_mode'] == 'upi' ? 'selected' : '' ?>>UPI</option>
                            <option value="credit" <?= $bill['payment_mode'] == 'credit' ? 'selected' : '' ?>>Credit</option>
                            <option value="insurance" <?= $bill['payment_mode'] == 'insurance' ? 'selected' : '' ?>>Insurance</option>
                        </select>
                    </form>
                </div>
            </div>
        </div>

        <?php if ($bill['notes']): ?>
        <div style="margin-bottom: 24px; padding: 12px; background: var(--bg); border-left: 4px solid var(--primary); border-radius: var(--r); font-size: 0.8rem;">
            <strong>Notes:</strong> <?= htmlspecialchars($bill['notes']) ?>
        </div>
        <?php endif; ?>

        <h4 style="margin: 20px 0 10px 0; font-size: 0.9rem; font-weight: 700; border-bottom: 1px solid var(--border); padding-bottom: 6px;">Dispensed Medicine Items</h4>
        <table class="calc-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Medicine Name</th>
                    <th>Batch</th>
                    <th>Expiry Date</th>
                    <th>Qty</th>
                    <th>Returned</th>
                    <th>MRP Rate</th>
                    <th>Disc %</th>
                    <th>GST %</th>
                    <th>Total</th>
                    <?php if ($bill['status'] === 'completed'): ?><th class="no-print">Action</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $index => $item): 
                    $returnedQty = (int)($item['returned_qty'] ?? 0);
                    $allowedReturn = $item['quantity'] - $returnedQty;
                ?>
                <tr <?= $returnedQty > 0 ? 'style="background-color: #fffbeb;"' : '' ?>>
                    <td><?= $index + 1 ?></td>
                    <td>
                        <strong><?= htmlspecialchars($item['name']) ?></strong>
                        <span style="display: block; font-size: 0.72rem; color: var(--text-secondary);"><?= htmlspecialchars($item['dosage_form'] . ' ' . $item['strength']) ?></span>
                    </td>
                    <td><span class="mono"><?= htmlspecialchars($item['batch_no']) ?></span></td>
                    <td><?= date('d-m-Y', strtotime($item['expiry_date'])) ?></td>
                    <td><?= htmlspecialchars($item['quantity']) ?> <?= htmlspecialchars($item['unit']) ?></td>
                    <td style="color:var(--danger); font-weight:700;"><?= $returnedQty > 0 ? $returnedQty : '-' ?></td>
                    <td>₹<?= number_format($item['unit_rate'], 2) ?></td>
                    <td><?= $item['discount_pct'] ?>%</td>
                    <td><?= $item['gst_percent'] ?>%</td>
                    <td><strong>₹<?= number_format($item['total'], 2) ?></strong></td>
                    <?php if ($bill['status'] === 'completed'): ?>
                    <td class="no-print">
                        <?php if ($allowedReturn > 0): ?>
                            <form method="POST" style="margin:0; display:flex; gap:4px; align-items:center;" onsubmit="return confirm('Return this item to stock? This will reduce the bill amount.');">
                                <input type="hidden" name="action" value="return_item">
                                <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                <input type="number" name="return_qty" max="<?= $allowedReturn ?>" min="1" value="1" style="width:45px; padding:2px; font-size:0.75rem; border:1px solid #ccc; border-radius:3px;">
                                <button type="submit" class="btn btn-warning btn-sm" style="padding:2px 6px; font-size:10px;">Return</button>
                            </form>
                        <?php else: ?>
                            <span class="badge-status cancelled" style="font-size:0.65rem;">Fully Returned</span>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="summary-container">
            <div class="summary-card">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span>₹<?= number_format($bill['sub_total'], 2) ?></span>
                </div>
                <div class="summary-row" style="color: var(--danger);">
                    <span>Discount</span>
                    <span>-₹<?= number_format($bill['discount'], 2) ?></span>
                </div>
                <div class="summary-row">
                    <span>Tax (GST)</span>
                    <span>₹<?= number_format($bill['tax_total'], 2) ?></span>
                </div>
                <div class="summary-row" style="font-size: 0.72rem; color: var(--text-secondary); padding-left: 10px;">
                    <span>CGST</span>
                    <span>₹<?= number_format($bill['tax_total']/2, 2) ?></span>
                </div>
                <div class="summary-row" style="font-size: 0.72rem; color: var(--text-secondary); padding-left: 10px;">
                    <span>SGST</span>
                    <span>₹<?= number_format($bill['tax_total']/2, 2) ?></span>
                </div>
                <div class="summary-row grand">
                    <span>Grand Total</span>
                    <span>₹<?= number_format($bill['grand_total'], 2) ?></span>
                </div>
            </div>
        </div>
        

    </div>
</div>

<!-- Printer-friendly Receipt -->
<div class="print-receipt-only" style="display: none;">
    <div class="print-header">
        <h2 style="margin: 0; font-size: 16px;"><?= htmlspecialchars(PMS_APP_NAME) ?></h2>
        <div style="font-size: 10px;"><?= htmlspecialchars(PMS_APP_TAGLINE) ?></div>
        <div style="font-size: 10px; margin-top: 5px;">PHARMACY RECEIPT</div>
    </div>
    
    <div class="print-grid">
        <div>
            <strong>Bill No:</strong> <?= htmlspecialchars($bill['bill_no']) ?><br>
            <strong>Date:</strong> <?= date('d-m-Y h:i A', strtotime($bill['created_at'])) ?><br>
            <strong>Status:</strong> <?= strtoupper($bill['status']) ?>
        </div>
        <div style="text-align: right;">
            <strong>Patient:</strong> <?= htmlspecialchars($bill['patient_name'] ?: 'Walk-in') ?><br>
            <strong>Doctor:</strong> <?= htmlspecialchars($bill['doctor_name'] ?: 'Self') ?><br>
            <strong>Mode:</strong> <?= strtoupper($bill['payment_mode']) ?>
        </div>
    </div>
    
    <table class="print-table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th>Item</th>
                <th>Batch</th>
                <th style="text-align: right;">Qty</th>
                <th style="text-align: right;">Rate</th>
                <th style="text-align: right;">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $idx => $item): ?>
            <tr>
                <td><?= $idx + 1 ?></td>
                <td><?= htmlspecialchars($item['name']) ?></td>
                <td><?= htmlspecialchars($item['batch_no']) ?></td>
                <td style="text-align: right;"><?= $item['quantity'] ?></td>
                <td style="text-align: right;"><?= number_format($item['unit_rate'], 2) ?></td>
                <td style="text-align: right;"><?= number_format($item['total'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <div class="print-totals">
        <div>
            <span>Subtotal:</span>
            <span>₹<?= number_format($bill['sub_total'], 2) ?></span>
        </div>
        <div>
            <span>Discount:</span>
            <span>-₹<?= number_format($bill['discount'], 2) ?></span>
        </div>
        <div>
            <span>GST Tax:</span>
            <span>₹<?= number_format($bill['tax_total'], 2) ?></span>
        </div>
        <div style="font-weight: bold; border-top: 1px dashed #000; padding-top: 4px; margin-top: 4px; font-size: 13px;">
            <span>Grand Total:</span>
            <span>₹<?= number_format($bill['grand_total'], 2) ?></span>
        </div>
    </div>
    
    <div style="margin-top: 50px; text-align: center; border-top: 1px dashed #000; padding-top: 10px; font-size: 10px;">
        Thank you for visiting! Get well soon.
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/layout.footer.php'; ?>
