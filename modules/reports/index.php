<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';

$pageTitle = 'Dispense Reports';
$activeNav = 'reports';

// Filters
$from   = $_GET['from']    ?? date('Y-m-01');
$to     = $_GET['to']      ?? date('Y-m-d');
$pmMode = PmsDB::escape($_GET['payment'] ?? '');
$bStatus= $_GET['b_status'] ?? '';
$fromE  = PmsDB::escape($from);
$toE    = PmsDB::escape($to);
$payWhere = $pmMode ? "AND payment_mode='{$pmMode}'" : '';
if ($bStatus === 'paid') {
    $payWhere .= " AND status='completed' AND payment_mode != 'credit'";
} elseif ($bStatus === 'unpaid') {
    $payWhere .= " AND (status='pending' OR payment_mode='credit')";
}

// Summary
$summary = PmsDB::fetchOne("SELECT COUNT(*) as cnt, COALESCE(SUM(grand_total),0) as total,
    COALESCE(SUM(discount),0) as disc, COALESCE(SUM(tax_total),0) as gst
    FROM pms_dispense WHERE DATE(dispense_date) BETWEEN '{$fromE}' AND '{$toE}' {$payWhere} AND status='completed'");

$pendingStats = PmsDB::fetchOne("SELECT COUNT(*) as pending_cnt, COALESCE(SUM(grand_total),0) as pending_total
    FROM pms_dispense WHERE DATE(dispense_date) BETWEEN '{$fromE}' AND '{$toE}' {$payWhere} AND (status='pending' OR payment_mode='credit')");

// By payment mode
$byMode = PmsDB::fetchAll("SELECT payment_mode, COUNT(*) as cnt, SUM(grand_total) as total
    FROM pms_dispense WHERE DATE(dispense_date) BETWEEN '{$fromE}' AND '{$toE}' AND status='completed'
    GROUP BY payment_mode ORDER BY total DESC");

// Dispense list
$dispenses = PmsDB::fetchAll("SELECT d.*, u.name as pharmacist
    FROM pms_dispense d LEFT JOIN pms_users u ON d.created_by=u.id
    WHERE DATE(d.dispense_date) BETWEEN '{$fromE}' AND '{$toE}' {$payWhere}
    ORDER BY d.dispense_date DESC LIMIT 200");

// Top medicines dispensed
$topMeds = PmsDB::fetchAll("SELECT m.name, SUM(di.quantity) as qty, SUM(di.total) as rev
    FROM pms_dispense_items di
    JOIN pms_medicines m ON di.medicine_id=m.id
    JOIN pms_dispense d ON di.dispense_id=d.id
    WHERE DATE(d.dispense_date) BETWEEN '{$fromE}' AND '{$toE}'
    GROUP BY m.id ORDER BY qty DESC LIMIT 8");

require_once __DIR__ . '/../../includes/layout.header.php';
?>

<!-- Filters -->
<div class="card" style="margin-bottom:20px">
  <form method="GET" style="display:flex;align-items:flex-end;gap:14px;flex-wrap:wrap">
    <div class="form-group" style="margin-bottom:0">
      <label class="form-label">From Date</label>
      <input type="date" name="from" class="form-control" value="<?= htmlspecialchars($from) ?>">
    </div>
    <div class="form-group" style="margin-bottom:0">
      <label class="form-label">To Date</label>
      <input type="date" name="to" class="form-control" value="<?= htmlspecialchars($to) ?>">
    </div>
    <div class="form-group" style="margin-bottom:0">
      <label class="form-label">Payment Mode</label>
      <select name="payment" class="form-control">
        <option value="">All Modes</option>
        <?php foreach (['cash','card','upi','credit','insurance'] as $pm): ?>
          <option value="<?= $pm ?>" <?= ($pmMode === $pm) ? 'selected' : '' ?>><?= ucfirst($pm) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="margin-bottom:0">
      <label class="form-label">Bill Status</label>
      <select name="b_status" class="form-control">
        <?php $bStat = $_GET['b_status'] ?? ''; ?>
        <option value="">All</option>
        <option value="paid" <?= $bStat === 'paid' ? 'selected' : '' ?>>Paid Only</option>
        <option value="unpaid" <?= $bStat === 'unpaid' ? 'selected' : '' ?>>Unpaid / Pending</option>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">Apply Filter</button>
    <a href="?" class="btn btn-secondary">Reset</a>
  </form>
</div>

<!-- Summary Stats -->
<div class="stat-grid" style="margin-bottom:20px">
  <div class="stat-card"><div class="stat-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div>
    <div class="stat-body"><div class="stat-value"><?= number_format($summary['cnt']) ?></div><div class="stat-label">Total Bills</div></div></div>
  <div class="stat-card"><div class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg></div>
    <div class="stat-body"><div class="stat-value">₹<?= number_format($summary['total'], 2) ?></div><div class="stat-label">Total Revenue</div></div></div>
  <div class="stat-card"><div class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/></svg></div>
    <div class="stat-body"><div class="stat-value">₹<?= number_format($pendingStats['pending_total'], 2) ?></div><div class="stat-label">Pending / Unpaid (<?= $pendingStats['pending_cnt'] ?>)</div></div></div>
  <div class="stat-card"><div class="stat-icon amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg></div>
    <div class="stat-body"><div class="stat-value">₹<?= number_format($summary['gst'], 2) ?></div><div class="stat-label">Total GST</div></div></div>
</div>

<div style="display:grid;grid-template-columns:1fr 300px;gap:20px;margin-bottom:20px">

<!-- Dispense Table -->
<div class="card">
  <div class="card-header">
    <div class="card-title">Dispense Bills</div>
    <span class="badge badge-info"><?= count($dispenses) ?> bills</span>
  </div>
  <div class="table-wrap">
    <table class="pms-table">
      <thead><tr><th>Bill No</th><th>Patient</th><th>Date</th><th>Total</th><th>Mode</th><th>Pharmacist</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
      <?php if (empty($dispenses)): ?>
        <tr><td colspan="8" style="text-align:center;padding:24px;color:var(--text-muted)">No bills found for selected period</td></tr>
      <?php else: foreach ($dispenses as $d): ?>
        <tr>
          <td><span class="mono"><?= htmlspecialchars($d['bill_no']) ?></span></td>
          <td><?= htmlspecialchars($d['patient_name'] ?: 'Walk-in') ?></td>
          <td style="font-size:.8rem"><?= date('d M Y h:i A', strtotime($d['dispense_date'])) ?></td>
          <td><strong>₹<?= number_format($d['grand_total'], 2) ?></strong></td>
          <td><span class="badge badge-info"><?= ucfirst($d['payment_mode']) ?></span></td>
          <td style="color:var(--text-muted);font-size:.8rem"><?= htmlspecialchars($d['pharmacist'] ?? '—') ?></td>
          <td>
            <?php
            $statusKey = strtolower(trim($d['status']));
            $sc = ['completed'=>'success','cancelled'=>'danger','refunded'=>'warning','pending'=>'muted','draft'=>'warning'][$statusKey] ?? 'muted';
            echo "<span class=\"badge badge-{$sc}\">" . ucfirst($d['status']) . "</span>";
            ?>
          </td>
          <td>
            <?php if ($statusKey === 'draft' || $statusKey === 'pending'): ?>
              <a href="<?= PMS_URL ?>modules/dispense/index.php?id=<?= $d['id'] ?>" class="btn btn-warning btn-sm" style="padding:2px 6px; font-size:11px;">Open Draft</a>
            <?php elseif ($statusKey === 'completed'): ?>
              <a href="<?= PMS_URL ?>modules/dispense/viewDrugDispenseNew.php?iDispenseID=<?= $d['id'] ?>" class="btn btn-info btn-sm" style="padding:2px 6px; font-size:11px; margin-right:4px;">View</a>
              <a href="<?= PMS_URL ?>modules/dispense/print_bill.php?id=<?= $d['id'] ?>" target="_blank" class="btn btn-secondary btn-sm" style="padding:2px 6px; font-size:11px;">Print Bill</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Side Stats -->
<div style="display:flex;flex-direction:column;gap:16px">
  <!-- Payment Breakdown -->
  <div class="card">
    <div class="card-title" style="margin-bottom:14px">By Payment Mode</div>
    <?php foreach ($byMode as $bm): ?>
    <div style="margin-bottom:10px">
      <div style="display:flex;justify-content:space-between;font-size:.82rem;margin-bottom:4px">
        <span style="font-weight:600"><?= ucfirst($bm['payment_mode']) ?></span>
        <span>₹<?= number_format($bm['total'],2) ?></span>
      </div>
      <div style="height:6px;background:var(--bg);border-radius:4px">
        <div style="height:100%;width:<?= $summary['total'] > 0 ? round(($bm['total']/$summary['total'])*100) : 0 ?>%;background:var(--primary);border-radius:4px"></div>
      </div>
      <div style="font-size:.72rem;color:var(--text-muted);margin-top:2px"><?= $bm['cnt'] ?> bills</div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Top Medicines -->
  <div class="card">
    <div class="card-title" style="margin-bottom:14px">Top Medicines</div>
    <?php if (empty($topMeds)): ?>
      <p style="color:var(--text-muted);font-size:.82rem">No data</p>
    <?php else: foreach ($topMeds as $tm): ?>
      <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);font-size:.82rem">
        <span><?= htmlspecialchars($tm['name']) ?></span>
        <div style="text-align:right">
          <div style="font-weight:700;color:var(--primary)"><?= $tm['qty'] ?> units</div>
          <div style="font-size:.72rem;color:var(--text-muted)">₹<?= number_format($tm['rev'],2) ?></div>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

</div>

<?php require_once __DIR__ . '/../../includes/layout.footer.php'; ?>
