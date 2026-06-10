<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';

PmsSession::requireLogin();

$pageTitle = 'Management Information System (MIS) & Analytics';
$activeNav = 'mis';

// Filter Period
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');
$fromE = PmsDB::escape($from);
$toE   = PmsDB::escape($to);

// 1. Sales metrics
$sales = PmsDB::fetchOne("
    SELECT COUNT(*) as bill_count,
           COALESCE(SUM(sub_total), 0) as sub_total,
           COALESCE(SUM(discount), 0) as discount,
           COALESCE(SUM(tax_total), 0) as tax_total,
           COALESCE(SUM(grand_total), 0) as grand_total
    FROM pms_dispense
    WHERE DATE(dispense_date) BETWEEN '{$fromE}' AND '{$toE}' AND status='completed'
");

// 2. Purchases metrics
$purchases = PmsDB::fetchOne("
    SELECT COALESCE(SUM(s.quantity * s.purchase_rate), 0) as cost_raw,
           COALESCE(SUM(s.quantity * s.purchase_rate * (s.disc_percent / 100)), 0) as discount_raw,
           COALESCE(SUM((s.quantity * s.purchase_rate - (s.quantity * s.purchase_rate * (s.disc_percent / 100))) * (m.gst_percent / 100)), 0) as gst_raw
    FROM pms_stock s
    JOIN pms_medicines m ON s.medicine_id = m.id
    WHERE DATE(s.purchase_date) BETWEEN '{$fromE}' AND '{$toE}'
       OR (s.purchase_date IS NULL AND DATE(s.created_at) BETWEEN '{$fromE}' AND '{$toE}')
");
$purchasesTotal = $purchases['cost_raw'] - $purchases['discount_raw'] + $purchases['gst_raw'];

// 3. Gross Profit Margin
$costOfSales = PmsDB::fetchOne("
    SELECT COALESCE(SUM(di.quantity * s.purchase_rate), 0) as cost
    FROM pms_dispense_items di
    JOIN pms_dispense d ON di.dispense_id = d.id
    LEFT JOIN pms_stock s ON di.stock_id = s.id
    WHERE DATE(d.dispense_date) BETWEEN '{$fromE}' AND '{$toE}' AND d.status='completed'
");
$netSales = $sales['grand_total'] - $sales['tax_total'];
$grossProfit = $netSales - $costOfSales['cost'];
$marginPct = $netSales > 0 ? ($grossProfit / $netSales) * 100 : 0;

// 4. Monthly GST liabilities (Sales vs Purchases input tax credit)
$salesGst = $sales['tax_total'];
$purchaseGst = $purchases['gst_raw'];
$netGstLiability = $salesGst - $purchaseGst;

// 5. Stock Value (Current Valuation)
$stockVal = PmsDB::fetchOne("
    SELECT SUM(quantity * purchase_rate) as buy_value,
           SUM(quantity * selling_rate) as sell_value
    FROM pms_stock
    WHERE quantity > 0
");

// 6. Expiry risk groups
$expiryRisk = PmsDB::fetchAll("
    SELECT 
        CASE 
            WHEN expiry_date < CURDATE() THEN 'Expired'
            WHEN expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'Under 30 Days'
            WHEN expiry_date BETWEEN DATE_ADD(CURDATE(), INTERVAL 31 DAY) AND DATE_ADD(CURDATE(), INTERVAL 90 DAY) THEN '30-90 Days'
            ELSE 'Safe (> 90 Days)'
        END as risk_grp,
        COUNT(*) as batch_count,
        SUM(quantity) as total_qty,
        SUM(quantity * purchase_rate) as value
    FROM pms_stock
    WHERE quantity > 0
    GROUP BY risk_grp
");

// 7. Top moving medicines
$topMedicines = PmsDB::fetchAll("
    SELECT m.name, m.dosage_form, m.strength, 
           SUM(di.quantity) as qty_sold, 
           SUM(di.total) as total_sales,
           AVG(di.unit_rate) as avg_sell_rate,
           AVG(s.purchase_rate) as avg_buy_rate
    FROM pms_dispense_items di
    JOIN pms_dispense d ON di.dispense_id = d.id
    JOIN pms_medicines m ON di.medicine_id = m.id
    LEFT JOIN pms_stock s ON di.stock_id = s.id
    WHERE DATE(d.dispense_date) BETWEEN '{$fromE}' AND '{$toE}' AND d.status='completed'
    GROUP BY m.id
    ORDER BY qty_sold DESC
    LIMIT 10
");

require_once __DIR__ . '/../../includes/layout.header.php';
?>

<!-- Custom CSS for MIS Dashboard -->
<style>
.mis-grid { display:grid; grid-template-columns: 2fr 1fr; gap:20px; margin-bottom:20px; }
.card-metric-row { display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:16px; margin-bottom:20px; }
.metric-card { background:#fff; border:1px solid var(--border); border-radius:var(--r-lg); padding:20px; display:flex; flex-direction:column; box-shadow:var(--shadow-sm); }
.metric-card .title { font-size:.78rem; font-weight:700; text-transform:uppercase; color:var(--text-muted); letter-spacing:.05em; }
.metric-card .val { font-size:1.6rem; font-weight:800; color:var(--text-primary); margin:8px 0; font-family:var(--font-head); }
.metric-card .footer { font-size:.75rem; color:var(--text-secondary); display:flex; align-items:center; gap:4px; }
.progress-bar-wrap { background:var(--bg); height:8px; border-radius:4px; overflow:hidden; margin-top:8px; }
.progress-bar-fill { background:var(--primary); height:100%; border-radius:4px; }
.progress-bar-fill.red { background:var(--danger); }
.progress-bar-fill.amber { background:var(--accent); }
.progress-bar-fill.green { background:var(--secondary); }

@media (max-width: 900px) {
  .mis-grid { grid-template-columns: 1fr; }
}

@media print {
  body { background: #fff !important; color: #000 !important; }
  .no-print { display: none !important; }
  .card { border: none !important; box-shadow: none !important; padding: 0 !important; }
  .mis-grid { grid-template-columns: 1fr !important; }
  .card-metric-row { grid-template-columns: 1fr 1fr !important; }
  .pms-table th, .pms-table td { border-bottom: 1px solid #ccc !important; padding: 6px 10px !important; }
}
</style>

<div class="card no-print" style="margin-bottom:20px">
  <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:16px">
    <form method="GET" style="display:flex;align-items:flex-end;gap:14px;flex-wrap:wrap">
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label">Analysis From Date</label>
        <input type="date" name="from" class="form-control" value="<?= htmlspecialchars($from) ?>">
      </div>
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label">Analysis To Date</label>
        <input type="date" name="to" class="form-control" value="<?= htmlspecialchars($to) ?>">
      </div>
      <button type="submit" class="btn btn-primary">Recalculate Analytics</button>
      <a href="?" class="btn btn-secondary">Reset Period</a>
    </form>
    
    <div style="display:flex;gap:8px">
      <button onclick="window.print()" class="btn btn-secondary">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;margin-right:4px"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
        Print Report
      </button>
      <a href="<?= PMS_URL ?>ajax/export.ajax.php?type=mis_sales&from=<?= $from ?>&to=<?= $to ?>" class="btn btn-success">
        Export Sales (Excel)
      </a>
      <a href="<?= PMS_URL ?>ajax/export.ajax.php?type=mis_purchases&from=<?= $from ?>&to=<?= $to ?>" class="btn btn-success">
        Export Purchases (Excel)
      </a>
    </div>
  </div>
</div>

<!-- Primary Financial Dashboard metrics -->
<div class="card-metric-row">
  <div class="metric-card">
    <span class="title">Net Sales (Excl. Tax)</span>
    <span class="val">₹<?= number_format($netSales, 2) ?></span>
    <span class="footer" style="color:var(--text-muted)">Gross sales less discounts &amp; tax</span>
  </div>
  <div class="metric-card">
    <span class="title">Gross Profit</span>
    <span class="val" style="color:var(--secondary)">₹<?= number_format($grossProfit, 2) ?></span>
    <span class="footer">Margin Rate: <b><?= number_format($marginPct, 1) ?>%</b></span>
  </div>
  <div class="metric-card">
    <span class="title">Stock Valuation (Buy Value)</span>
    <span class="val">₹<?= number_format($stockVal['buy_value'] ?: 0, 2) ?></span>
    <span class="footer">Selling Valuation: <b>₹<?= number_format($stockVal['sell_value'] ?: 0, 2) ?></b></span>
  </div>
  <div class="metric-card">
    <span class="title">Total Goods Receipts</span>
    <span class="val">₹<?= number_format($purchasesTotal, 2) ?></span>
    <span class="footer" style="color:var(--text-muted)">Vendor invoices in this period</span>
  </div>
</div>

<div class="mis-grid">
  <!-- Left Side: GST and Margin analysis -->
  <div style="display:flex;flex-direction:column;gap:20px">
    
    <!-- GST Liabilities Split -->
    <div class="card">
      <div class="card-title" style="margin-bottom:14px">GST Liabilities &amp; Tax Settlement</div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:16px">
        <div style="background:var(--bg);padding:14px;border-radius:var(--r)">
          <div style="font-size:.78rem;font-weight:700;color:var(--text-secondary)">OUTPUT TAX liability (On Sales)</div>
          <div style="font-size:1.3rem;font-weight:800;color:var(--primary);margin:6px 0">₹<?= number_format($salesGst, 2) ?></div>
          <div style="display:flex;justify-content:space-between;font-size:.72rem;color:var(--text-secondary)">
            <span>CGST (50%): ₹<?= number_format($salesGst/2, 2) ?></span>
            <span>SGST (50%): ₹<?= number_format($salesGst/2, 2) ?></span>
          </div>
        </div>
        <div style="background:var(--bg);padding:14px;border-radius:var(--r)">
          <div style="font-size:.78rem;font-weight:700;color:var(--text-secondary)">INPUT TAX credit (On Purchases)</div>
          <div style="font-size:1.3rem;font-weight:800;color:var(--secondary);margin:6px 0">₹<?= number_format($purchaseGst, 2) ?></div>
          <div style="display:flex;justify-content:space-between;font-size:.72rem;color:var(--text-secondary)">
            <span>CGST (50%): ₹<?= number_format($purchaseGst/2, 2) ?></span>
            <span>SGST (50%): ₹<?= number_format($purchaseGst/2, 2) ?></span>
          </div>
        </div>
      </div>
      <div style="padding:14px;border-radius:var(--r);border:1px solid <?= $netGstLiability >= 0 ? '#bbf7d0' : '#fca5a5' ?>;background:<?= $netGstLiability >= 0 ? '#f0fdf4' : '#fef2f2' ?>;display:flex;justify-content:space-between;align-items:center">
        <div>
          <strong style="color:<?= $netGstLiability >= 0 ? '#065f46' : '#991b1b' ?>;font-size:.85rem">
            <?= $netGstLiability >= 0 ? 'Net GST Payable to Govt' : 'Carry Forward GST Input Credit' ?>
          </strong>
          <div style="font-size:.72rem;color:var(--text-secondary);margin-top:2px">Net settlement calculated as Output Tax minus Input Tax credit</div>
        </div>
        <div style="text-align:right">
          <div style="font-size:1.35rem;font-weight:800;color:<?= $netGstLiability >= 0 ? '#065f46' : '#991b1b' ?>">₹<?= number_format(abs($netGstLiability), 2) ?></div>
          <span style="font-size:.7rem;color:var(--text-muted)">
            CGST: ₹<?= number_format(abs($netGstLiability)/2, 2) ?> | SGST: ₹<?= number_format(abs($netGstLiability)/2, 2) ?>
          </span>
        </div>
      </div>
    </div>

    <!-- Product Margin & Sales Analysis -->
    <div class="card">
      <div class="card-title" style="margin-bottom:14px">Product Performance &amp; Margins</div>
      <div class="table-wrap">
        <table class="pms-table">
          <thead>
            <tr>
              <th>Medicine</th>
              <th style="text-align:right">Qty Dispensed</th>
              <th style="text-align:right">Avg Buy Rate</th>
              <th style="text-align:right">Avg Sell Rate</th>
              <th style="text-align:right">Gross Revenue</th>
              <th style="text-align:right">Profit Margin %</th>
            </tr>
          </thead>
          <tbody>
          <?php if (empty($topMedicines)): ?>
            <tr><td colspan="6" style="text-align:center;padding:24px;color:var(--text-muted)">No sales data for this period</td></tr>
          <?php else: foreach ($topMedicines as $tm): 
              $buyVal = $tm['avg_buy_rate'] ?: 0;
              $sellVal = $tm['avg_sell_rate'] ?: 0;
              $marginAmt = $sellVal - $buyVal;
              $marginPctVal = $sellVal > 0 ? ($marginAmt / $sellVal) * 100 : 0;
          ?>
            <tr>
              <td>
                <strong><?= htmlspecialchars($tm['name']) ?></strong>
                <br><span style="font-size:.72rem;color:var(--text-muted)"><?= htmlspecialchars($tm['dosage_form'] . ' ' . $tm['strength']) ?></span>
              </td>
              <td style="text-align:right;font-family:var(--font-mono)"><?= number_format($tm['qty_sold']) ?></td>
              <td style="text-align:right;font-family:var(--font-mono)">₹<?= number_format($buyVal, 2) ?></td>
              <td style="text-align:right;font-family:var(--font-mono)">₹<?= number_format($sellVal, 2) ?></td>
              <td style="text-align:right;font-family:var(--font-mono);font-weight:700">₹<?= number_format($tm['total_sales'], 2) ?></td>
              <td style="text-align:right">
                <span class="badge badge-<?= $marginPctVal > 15 ? 'success' : ($marginPctVal > 0 ? 'warning' : 'danger') ?>">
                  <?= number_format($marginPctVal, 1) ?>%
                </span>
              </td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>

  <!-- Right Side: Expiry Risks & Inventory Health -->
  <div>
    <div class="card" style="margin-bottom:20px">
      <div class="card-title" style="margin-bottom:14px">Expiry Risk Assessment</div>
      <p style="font-size:.78rem;color:var(--text-muted);margin-bottom:14px">Risk distribution based on expiration dates of active batches</p>
      
      <?php 
      $riskColors = [
          'Expired' => 'red',
          'Under 30 Days' => 'red',
          '30-90 Days' => 'amber',
          'Safe (> 90 Days)' => 'green'
      ];
      // Calculate total stock value for progress percentages
      $totalRiskVal = array_sum(array_column($expiryRisk, 'value')) ?: 1;
      
      foreach (['Expired', 'Under 30 Days', '30-90 Days', 'Safe (> 90 Days)'] as $riskLabel):
          $matched = array_filter($expiryRisk, fn($r) => $r['risk_grp'] === $riskLabel);
          $risk = reset($matched) ?: ['batch_count' => 0, 'total_qty' => 0, 'value' => 0];
          $color = $riskColors[$riskLabel];
          $pct = ($risk['value'] / $totalRiskVal) * 100;
      ?>
      <div style="margin-bottom:14px">
        <div style="display:flex;justify-content:space-between;font-size:.82rem;margin-bottom:4px">
          <span style="font-weight:600"><?= $riskLabel ?></span>
          <span style="font-family:var(--font-mono)">₹<?= number_format($risk['value'], 2) ?></span>
        </div>
        <div class="progress-bar-wrap">
          <div class="progress-bar-fill <?= $color ?>" style="width: <?= $pct ?>%"></div>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:.7rem;color:var(--text-muted);margin-top:2px">
          <span><?= $risk['batch_count'] ?> batches</span>
          <span><?= number_format($risk['total_qty']) ?> units</span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Quick Performance Analysis -->
    <div class="card">
      <div class="card-title" style="margin-bottom:14px">Audit Summary</div>
      <div style="display:flex;flex-direction:column;gap:12px">
        <div style="display:flex;justify-content:space-between;font-size:.8rem;padding-bottom:8px;border-bottom:1px solid var(--border)">
          <span style="color:var(--text-secondary)">Total Bills Settled:</span>
          <strong style="color:var(--text-primary)"><?= number_format($sales['bill_count']) ?></strong>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:.8rem;padding-bottom:8px;border-bottom:1px solid var(--border)">
          <span style="color:var(--text-secondary)">Avg. Cart Value:</span>
          <strong style="color:var(--text-primary)">
            ₹<?= number_format($sales['bill_count'] > 0 ? $sales['grand_total'] / $sales['bill_count'] : 0, 2) ?>
          </strong>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:.8rem;padding-bottom:8px;border-bottom:1px solid var(--border)">
          <span style="color:var(--text-secondary)">Total Discount Rate:</span>
          <strong style="color:var(--danger)">
            ₹<?= number_format($sales['discount'], 2) ?> 
            (<?= number_format($sales['sub_total'] > 0 ? ($sales['discount'] / $sales['sub_total']) * 100 : 0, 1) ?>%)
          </strong>
        </div>
      </div>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/../../includes/layout.footer.php'; ?>
