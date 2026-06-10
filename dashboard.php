<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/PmsSession.php';
require_once __DIR__ . '/classes/PmsAuth.php';

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';

// Fetch summary stats
$today = date('Y-m-d');
$totalMeds    = PmsDB::fetchOne("SELECT COUNT(*) as c FROM pms_medicines WHERE is_active=1")['c'] ?? 0;
$totalStock   = PmsDB::fetchOne("SELECT COALESCE(SUM(quantity),0) as c FROM pms_stock")['c'] ?? 0;
$todayBills   = PmsDB::fetchOne("SELECT COUNT(*) as c FROM pms_dispense WHERE DATE(dispense_date)='{$today}'")['c'] ?? 0;
$todaySales   = PmsDB::fetchOne("SELECT COALESCE(SUM(grand_total),0) as c FROM pms_dispense WHERE DATE(dispense_date)='{$today}'")['c'] ?? 0;
$lowStock     = PmsDB::fetchOne("SELECT COUNT(*) as c FROM pms_medicines m LEFT JOIN (SELECT medicine_id, SUM(quantity) qty FROM pms_stock GROUP BY medicine_id) s ON m.id=s.medicine_id WHERE m.is_active=1 AND (s.qty IS NULL OR s.qty <= m.reorder_level)")['c'] ?? 0;
$nearExpiry   = PmsDB::fetchOne("SELECT COUNT(*) as c FROM pms_stock WHERE expiry_date BETWEEN '{$today}' AND DATE_ADD('{$today}', INTERVAL 30 DAY) AND quantity > 0")['c'] ?? 0;
$recentBills  = PmsDB::fetchAll("SELECT d.bill_no, d.patient_name, d.grand_total, d.payment_mode, d.created_at, u.name as user_name FROM pms_dispense d LEFT JOIN pms_users u ON d.created_by=u.id ORDER BY d.created_at DESC LIMIT 8");
$recentStock  = PmsDB::fetchAll("SELECT m.name, m.unit, COALESCE(s.qty,0) as qty, m.reorder_level FROM pms_medicines m LEFT JOIN (SELECT medicine_id, SUM(quantity) qty FROM pms_stock GROUP BY medicine_id) s ON m.id=s.medicine_id WHERE m.is_active=1 AND (s.qty IS NULL OR s.qty <= m.reorder_level+5) ORDER BY qty ASC LIMIT 6");

require_once __DIR__ . '/includes/layout.header.php';
?>

<!-- Stat Cards -->
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-icon blue">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 3H5a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2V5a2 2 0 00-2-2z"/><path d="M12 8v8M8 12h8"/></svg>
    </div>
    <div class="stat-body">
      <div class="stat-value"><?= number_format($totalMeds) ?></div>
      <div class="stat-label">Active Medicines</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 7H4a2 2 0 00-2 2v10a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2z"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg>
    </div>
    <div class="stat-body">
      <div class="stat-value"><?= number_format($totalStock) ?></div>
      <div class="stat-label">Total Stock Units</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
    </div>
    <div class="stat-body">
      <div class="stat-value"><?= number_format($todayBills) ?></div>
      <div class="stat-label">Today's Bills</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
    </div>
    <div class="stat-body">
      <div class="stat-value">₹<?= number_format($todaySales, 2) ?></div>
      <div class="stat-label">Today's Revenue</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon red">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    </div>
    <div class="stat-body">
      <div class="stat-value"><?= number_format($lowStock) ?></div>
      <div class="stat-label">Low Stock Items</div>
      <?php if ($lowStock > 0): ?><div class="stat-change down">⚠ Needs reorder</div><?php endif; ?>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon amber">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
    </div>
    <div class="stat-body">
      <div class="stat-value"><?= number_format($nearExpiry) ?></div>
      <div class="stat-label">Expiring in 30 Days</div>
      <?php if ($nearExpiry > 0): ?><div class="stat-change down">Check inventory</div><?php endif; ?>
    </div>
  </div>
</div>

<!-- Content Grid -->
<div style="display:grid;grid-template-columns:1fr 360px;gap:20px">

  <!-- Recent Bills -->
  <div class="card">
    <div class="card-header">
      <div>
        <div class="card-title">Recent Dispense Bills</div>
        <div class="card-subtitle">Latest dispensing transactions</div>
      </div>
      <a href="<?= PMS_URL ?>modules/dispense/index.php" class="btn btn-secondary btn-sm">View All</a>
    </div>
    <?php if (empty($recentBills)): ?>
    <p style="color:var(--text-muted);font-size:.85rem;text-align:center;padding:24px">No bills today</p>
    <?php else: ?>
    <div class="table-wrap">
      <table class="pms-table">
        <thead><tr><th>Bill No</th><th>Patient</th><th>Amount</th><th>Payment</th><th>Time</th></tr></thead>
        <tbody>
        <?php foreach ($recentBills as $b): ?>
          <tr>
            <td><span class="mono"><?= htmlspecialchars($b['bill_no']) ?></span></td>
            <td><?= htmlspecialchars($b['patient_name'] ?: 'Walk-in') ?></td>
            <td><strong>₹<?= number_format($b['grand_total'], 2) ?></strong></td>
            <td><span class="badge badge-info"><?= ucfirst($b['payment_mode']) ?></span></td>
            <td style="color:var(--text-muted);font-size:.78rem"><?= date('h:i A', strtotime($b['created_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- Low Stock Alert -->
  <div class="card">
    <div class="card-header">
      <div>
        <div class="card-title">Low Stock Alert</div>
        <div class="card-subtitle">Items at or below reorder level</div>
      </div>
    </div>
    <?php if (empty($recentStock)): ?>
    <p style="color:var(--text-muted);font-size:.85rem;text-align:center;padding:24px">✓ All stock levels OK</p>
    <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:10px">
      <?php foreach ($recentStock as $s): 
        $pct = $s['reorder_level'] > 0 ? min(100, round(($s['qty'] / ($s['reorder_level']*2)) * 100)) : 0;
        $color = $s['qty'] == 0 ? 'var(--danger)' : ($s['qty'] <= $s['reorder_level'] ? 'var(--accent)' : 'var(--secondary)');
      ?>
      <div style="padding:12px;background:var(--bg);border-radius:var(--r);border:1px solid var(--border)">
        <div style="display:flex;justify-content:space-between;margin-bottom:6px">
          <span style="font-size:.82rem;font-weight:600"><?= htmlspecialchars($s['name']) ?></span>
          <span style="font-size:.78rem;color:<?= $color ?>;font-weight:700"><?= $s['qty'] ?> <?= $s['unit'] ?></span>
        </div>
        <div style="height:4px;background:var(--border);border-radius:4px;overflow:hidden">
          <div style="height:100%;width:<?= $pct ?>%;background:<?= $color ?>;border-radius:4px;transition:width .4s"></div>
        </div>
        <div style="font-size:.7rem;color:var(--text-muted);margin-top:4px">Reorder at: <?= $s['reorder_level'] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <a href="<?= PMS_URL ?>modules/inventory/index.php" class="btn btn-secondary btn-sm" style="margin-top:14px;width:100%;justify-content:center">View Full Inventory</a>
    <?php endif; ?>
  </div>

</div>

<?php require_once __DIR__ . '/includes/layout.footer.php'; ?>
