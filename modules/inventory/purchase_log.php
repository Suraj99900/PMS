<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';

$pageTitle = 'Purchased Items Report';
$activeNav = 'purchases';

// Filters
$from     = $_GET['from'] ?? date('Y-m-01');
$to       = $_GET['to']   ?? date('Y-m-d');
$vendorId = (int)($_GET['vendor_id'] ?? 0);
$search   = PmsDB::escape(trim($_GET['q'] ?? ''));

$fromE = PmsDB::escape($from);
$toE   = PmsDB::escape($to);

$where = "WHERE 1=1";
if ($from) {
    $where .= " AND (s.purchase_date BETWEEN '{$fromE}' AND '{$toE}' OR (s.purchase_date IS NULL AND DATE(s.created_at) BETWEEN '{$fromE}' AND '{$toE}'))";
}
if ($vendorId) {
    $where .= " AND s.vendor_id = {$vendorId}";
}
if ($search) {
    $where .= " AND (m.name LIKE '%{$search}%' OR s.batch_no LIKE '%{$search}%' OR s.invoice_no LIKE '%{$search}%')";
}

// Fetch purchases
$purchases = PmsDB::fetchAll("
    SELECT s.*, m.name as medicine_name, m.unit, m.gst_percent as medicine_gst, v.name as vendor_name
    FROM pms_stock s
    JOIN pms_medicines m ON s.medicine_id = m.id
    LEFT JOIN pms_vendors v ON s.vendor_id = v.id
    {$where}
    ORDER BY s.purchase_date DESC, s.id DESC
");

// Fetch vendors for filter dropdown
$vendors = PmsDB::fetchAll("SELECT id, name FROM pms_vendors WHERE is_active = 1 ORDER BY name");

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=purchased_items_' . date('Ymd_His') . '.csv');
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    fputcsv($output, ['#', 'Purchase Date', 'Invoice No', 'Vendor', 'Medicine Name', 'Batch No', 'Expiry Date', 'Qty', 'Free Qty', 'Purchase Rate', 'GST %', 'Disc %', 'Total Amount']);
    
    foreach ($purchases as $idx => $p) {
        $pDate = $p['purchase_date'] ? date('d-m-Y', strtotime($p['purchase_date'])) : date('d-m-Y', strtotime($p['created_at']));
        $gstPercent = $p['gst_percent'] > 0 ? $p['gst_percent'] : $p['medicine_gst'];
        $baseAmt = $p['quantity'] * $p['purchase_rate'];
        $discAmt = $baseAmt * ($p['disc_percent'] / 100);
        $taxable = $baseAmt - $discAmt;
        $taxAmt = $taxable * ($gstPercent / 100);
        $totalAmt = $taxable + $taxAmt;
        
        fputcsv($output, [
            $idx + 1,
            $pDate,
            $p['invoice_no'] ?: '—',
            $p['vendor_name'] ?: 'Direct Purchase',
            $p['medicine_name'],
            $p['batch_no'],
            date('d-m-Y', strtotime($p['expiry_date'])),
            $p['quantity'],
            $p['free_quantity'],
            number_format($p['purchase_rate'], 2),
            $gstPercent . '%',
            $p['disc_percent'] . '%',
            number_format($totalAmt, 2)
        ]);
    }
    fclose($output);
    exit;
}

require_once __DIR__ . '/../../includes/layout.header.php';
?>

<!-- Print Styles -->
<style>
@media print {
  body * { visibility: hidden; }
  .print-area, .print-area * { visibility: visible; }
  .print-area { position: absolute; left: 0; top: 0; width: 100%; }
  .no-print { display: none !important; }
  .card { border: none !important; box-shadow: none !important; background: transparent !important; }
}
</style>

<div class="print-area">
  <!-- Header info visible only in print/PDF -->
  <div style="display:none;margin-bottom:20px;border-bottom:2px solid #333;padding-bottom:10px" class="print-only">
    <div style="display:flex;justify-content:between;align-items:center">
      <div>
        <h2 style="margin:0;color:var(--primary)">PharmaFlow PMS</h2>
        <p style="margin:4px 0 0 0;font-size:.85rem;color:var(--text-muted)">Purchased Items &amp; Goods Receipt Note (GRN) Report</p>
      </div>
      <div style="text-align:right">
        <p style="margin:0;font-size:.85rem"><b>Period:</b> <?= date('d-m-Y', strtotime($from)) ?> to <?= date('d-m-Y', strtotime($to)) ?></p>
        <p style="margin:4px 0 0 0;font-size:.85rem;color:var(--text-muted)">Generated on: <?= date('d-m-Y H:i') ?></p>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header no-print">
      <div>
        <div class="card-title">Purchased Items &amp; GRN Log</div>
        <div class="card-subtitle">List of inventory receipts and vendor purchases</div>
      </div>
      <div style="display:flex;gap:8px">
        <button onclick="window.print()" class="btn btn-secondary btn-sm">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
          Print / PDF
        </button>
        <a href="<?= PMS_URL ?>ajax/export.ajax.php?type=mis_purchases&from=<?= $from ?>&to=<?= $to ?>&vendor_id=<?= $vendorId ?>&q=<?= urlencode($search) ?>" class="btn btn-primary btn-sm">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
          Export Excel
        </a>
      </div>
    </div>

    <!-- Filters (No Print) -->
    <div class="no-print" style="background:var(--bg);padding:14px;border-radius:var(--r);margin-bottom:18px;border:1px solid var(--border)">
      <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
        <div class="form-group" style="margin-bottom:0">
          <label class="form-label">From Date</label>
          <input type="date" name="from" class="form-control" value="<?= htmlspecialchars($from) ?>">
        </div>
        <div class="form-group" style="margin-bottom:0">
          <label class="form-label">To Date</label>
          <input type="date" name="to" class="form-control" value="<?= htmlspecialchars($to) ?>">
        </div>
        <div class="form-group" style="margin-bottom:0">
          <label class="form-label">Vendor</label>
          <select name="vendor_id" class="form-control" style="min-width:180px">
            <option value="">All Vendors</option>
            <?php foreach ($vendors as $v): ?>
              <option value="<?= $v['id'] ?>" <?= $vendorId === (int)$v['id'] ? 'selected' : '' ?>><?= htmlspecialchars($v['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group" style="margin-bottom:0;flex:1;min-width:200px">
          <label class="form-label">Search Medicine / Invoice / Batch</label>
          <input type="text" name="q" class="form-control" placeholder="Search keyword…" value="<?= htmlspecialchars($search) ?>">
        </div>
        <div style="display:flex;gap:8px">
          <button type="submit" class="btn btn-primary">Apply Filters</button>
          <a href="?" class="btn btn-secondary">Reset</a>
        </div>
      </form>
    </div>

    <!-- Purchases Table -->
    <div class="table-wrap">
      <table class="pms-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Date</th>
            <th>Invoice No</th>
            <th>Vendor</th>
            <th>Medicine Name</th>
            <th>Batch</th>
            <th>Expiry</th>
            <th style="text-align:right">Qty</th>
            <th style="text-align:right">Free Qty</th>
            <th style="text-align:right">Purchase Rate</th>
            <th style="text-align:right">GST%</th>
            <th style="text-align:right">Disc%</th>
            <th style="text-align:right">Total Amount</th>
            <th style="text-align:center" class="no-print">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php 
        $grandTotal = 0;
        $totalQty = 0;
        if (empty($purchases)): 
        ?>
          <tr><td colspan="14" style="text-align:center;padding:32px;color:var(--text-muted)">No purchase records found</td></tr>
        <?php 
        else: 
        foreach ($purchases as $idx => $p): 
          $pDate = $p['purchase_date'] ? date('d-m-Y', strtotime($p['purchase_date'])) : date('d-m-Y', strtotime($p['created_at']));
          $gstPercent = $p['gst_percent'] > 0 ? $p['gst_percent'] : $p['medicine_gst'];
          $baseAmt = $p['quantity'] * $p['purchase_rate'];
          $discAmt = $baseAmt * ($p['disc_percent'] / 100);
          $taxable = $baseAmt - $discAmt;
          $taxAmt = $taxable * ($gstPercent / 100);
          $totalAmt = $taxable + $taxAmt;
          
          $grandTotal += $totalAmt;
          $totalQty += $p['quantity'];
        ?>
          <tr>
            <td style="color:var(--text-muted)"><?= $idx+1 ?></td>
            <td style="white-space:nowrap"><?= $pDate ?></td>
            <td><span class="mono"><?= htmlspecialchars($p['invoice_no'] ?: '—') ?></span></td>
            <td><strong><?= htmlspecialchars($p['vendor_name'] ?: 'Direct Purchase') ?></strong></td>
            <td>
              <strong><?= htmlspecialchars($p['medicine_name']) ?></strong>
            </td>
            <td><span class="mono"><?= htmlspecialchars($p['batch_no']) ?></span></td>
            <td style="white-space:nowrap"><?= date('m/Y', strtotime($p['expiry_date'])) ?></td>
            <td style="text-align:right;font-family:var(--font-mono)"><?= number_format($p['quantity']) ?></td>
            <td style="text-align:right;font-family:var(--font-mono)"><?= number_format($p['free_quantity']) ?></td>
            <td style="text-align:right;font-family:var(--font-mono)">₹<?= number_format($p['purchase_rate'], 2) ?></td>
            <td style="text-align:right;font-family:var(--font-mono)"><?= number_format($gstPercent, 1) ?>%</td>
            <td style="text-align:right;font-family:var(--font-mono)"><?= number_format($p['disc_percent'], 1) ?>%</td>
            <td style="text-align:right;font-family:var(--font-mono);font-weight:700;color:var(--primary)">₹<?= number_format($totalAmt, 2) ?></td>
            <td style="text-align:center;display:flex;gap:4px;justify-content:center;" class="no-print">
              <a href="print_purchase.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-secondary btn-sm" style="padding:4px 8px;font-size:.75rem" title="Print Invoice">Print</a>
              <a href="add_stock.php?id=<?= $p['id'] ?>" class="btn btn-primary btn-sm" style="padding:4px 8px;font-size:.75rem">Edit</a>
            </td>
          </tr>
        <?php endforeach; ?>
          <!-- Totals Row -->
          <tr style="background:var(--bg);font-weight:700;border-top:2px solid var(--border)">
            <td colspan="7" style="text-align:right">Total:</td>
            <td style="text-align:right;font-family:var(--font-mono)"><?= number_format($totalQty) ?></td>
            <td></td>
            <td></td>
            <td></td>
            <td></td>
            <td style="text-align:right;font-family:var(--font-mono);color:var(--primary);font-size:1rem">₹<?= number_format($grandTotal, 2) ?></td>
            <td class="no-print"></td>
          </tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
// Print optimization
window.addEventListener('beforeprint', () => {
    document.querySelectorAll('.print-only').forEach(el => el.style.display = 'block');
});
window.addEventListener('afterprint', () => {
    document.querySelectorAll('.print-only').forEach(el => el.style.display = 'none');
});
</script>

<?php require_once __DIR__ . '/../../includes/layout.footer.php'; ?>
