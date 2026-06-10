<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';

$medId = (int)($_GET['id'] ?? 0);
$medicine = PmsDB::fetchOne("SELECT * FROM pms_medicines WHERE id = {$medId} AND is_active = 1");

if (!$medicine) {
    echo "<h3>Medicine Not Found</h3>";
    exit;
}

$pageTitle = 'Stock Batches: ' . $medicine['name'];
$activeNav = 'inventory';

// Fetch all batches for this medicine
$batches = PmsDB::fetchAll("
    SELECT s.*, v.name as vendor_name 
    FROM pms_stock s
    LEFT JOIN pms_vendors v ON s.vendor_id = v.id
    WHERE s.medicine_id = {$medId}
    ORDER BY s.expiry_date ASC, s.id DESC
");

// Handle simple update if requested
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_qty') {
    $stockId = (int)$_POST['stock_id'];
    $newQty = (int)$_POST['quantity'];
    PmsDB::query("UPDATE pms_stock SET quantity = {$newQty} WHERE id = {$stockId} AND medicine_id = {$medId}");
    header("Location: stock_detail.php?id={$medId}&success=1");
    exit;
}

require_once __DIR__ . '/../../includes/layout.header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
  <div style="display:flex;align-items:center;gap:12px">
    <a href="index.php" class="btn btn-secondary btn-sm">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
      Back to Inventory
    </a>
    <h2 class="topbar-title" style="margin:0"><?= htmlspecialchars($medicine['name']) ?></h2>
  </div>
  <div>
    <a href="add_stock.php?medicine_id=<?= $medId ?>" class="btn btn-primary btn-sm">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Receive Stock Batch
    </a>
  </div>
</div>

<?php if (isset($_GET['success'])): ?>
  <div class="alert alert-success">Batch stock quantity updated successfully.</div>
<?php endif; ?>

<!-- Medicine Details Card -->
<div class="card" style="margin-bottom:20px">
  <div class="card-title" style="margin-bottom:14px">Medicine Details</div>
  <div class="form-row-3" style="font-size:.85rem">
    <div>
      <span style="color:var(--text-muted)">Generic Name:</span> <strong><?= htmlspecialchars($medicine['generic_name'] ?: 'N/A') ?></strong><br>
      <span style="color:var(--text-muted)">Brand/Manufacturer:</span> <strong><?= htmlspecialchars($medicine['brand_name'] ?: 'N/A') ?></strong><br>
      <span style="color:var(--text-muted)">Category:</span> <strong><?= htmlspecialchars($medicine['category'] ?: 'N/A') ?></strong>
    </div>
    <div>
      <span style="color:var(--text-muted)">Dosage Form &amp; Strength:</span> <strong><?= htmlspecialchars($medicine['dosage_form'] . ' ' . $medicine['strength']) ?></strong><br>
      <span style="color:var(--text-muted)">Tracking Unit:</span> <strong><?= htmlspecialchars($medicine['unit']) ?></strong><br>
      <span style="color:var(--text-muted)">HSN Code:</span> <strong><?= htmlspecialchars($medicine['hsn_code'] ?: 'N/A') ?></strong>
    </div>
    <div>
      <span style="color:var(--text-muted)">Selling Price (MRP):</span> <strong>₹<?= number_format($medicine['selling_rate'], 2) ?></strong><br>
      <span style="color:var(--text-muted)">Reorder Warning Level:</span> <strong style="color:var(--accent)"><?= $medicine['reorder_level'] ?> units</strong><br>
      <span style="color:var(--text-muted)">GST Rate:</span> <strong><?= $medicine['gst_percent'] ?>%</strong>
    </div>
  </div>
</div>

<!-- Batches Table -->
<div class="card">
  <div class="card-title" style="margin-bottom:14px">All Associated Stock Batches</div>
  <div class="table-wrap">
    <table class="pms-table">
      <thead>
        <tr>
          <th>Batch No</th>
          <th>Expiry Date</th>
          <th style="text-align:right">Current Qty</th>
          <th style="text-align:right">Purchase Rate</th>
          <th style="text-align:right">MRP (Selling)</th>
          <th>Vendor</th>
          <th>Invoice &amp; Purchase Date</th>
          <th style="text-align:center" class="no-print">Adjust Qty</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($batches)): ?>
        <tr><td colspan="8" style="text-align:center;padding:32px;color:var(--text-muted)">No stock batches received for this medicine yet.</td></tr>
      <?php else: foreach ($batches as $b): 
        $isExp = strtotime($b['expiry_date']) < time();
        $isLow = $b['quantity'] <= 5 && $b['quantity'] > 0;
      ?>
        <tr>
          <td>
            <strong class="mono"><?= htmlspecialchars($b['batch_no']) ?></strong>
            <?php if ($isExp): ?>
              <span class="badge badge-danger" style="margin-left:6px;font-size:.65rem">Expired</span>
            <?php elseif ($b['quantity'] == 0): ?>
              <span class="badge badge-muted" style="margin-left:6px;font-size:.65rem">Depleted</span>
            <?php endif; ?>
          </td>
          <td>
            <span style="color:<?= $isExp ? 'var(--danger)' : 'inherit' ?>;font-weight:<?= $isExp ? '700' : 'normal' ?>">
              <?= date('d-m-Y', strtotime($b['expiry_date'])) ?>
            </span>
          </td>
          <td style="text-align:right;font-family:var(--font-mono);font-weight:700">
            <?= number_format($b['quantity']) ?>
          </td>
          <td style="text-align:right;font-family:var(--font-mono)">₹<?= number_format($b['purchase_rate'], 2) ?></td>
          <td style="text-align:right;font-family:var(--font-mono)">₹<?= number_format($b['selling_rate'], 2) ?></td>
          <td><?= htmlspecialchars($b['vendor_name'] ?: 'Direct Intake') ?></td>
          <td>
            <span class="mono"><?= htmlspecialchars($b['invoice_no'] ?: '—') ?></span>
            <?php if ($b['purchase_date']): ?><br><span style="font-size:.72rem;color:var(--text-muted)"><?= date('d-m-Y', strtotime($b['purchase_date'])) ?></span><?php endif; ?>
          </td>
          <td style="text-align:center" class="no-print">
            <form method="POST" style="display:inline-flex;gap:6px;align-items:center">
              <input type="hidden" name="action" value="update_qty">
              <input type="hidden" name="stock_id" value="<?= $b['id'] ?>">
              <input type="number" name="quantity" class="form-control" style="width:75px;padding:4px 6px;font-size:.78rem" value="<?= $b['quantity'] ?>" min="0">
              <button type="submit" class="btn btn-secondary btn-sm" style="padding:4px 8px">Set</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/layout.footer.php'; ?>
