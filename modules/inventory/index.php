<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';

PmsSession::requireLogin();

$pageTitle = 'Inventory Management';
$activeNav = 'inventory';

$search = PmsDB::escape(trim($_GET['q'] ?? ''));
$where  = $search ? "AND (m.name LIKE '%{$search}%' OR m.generic_name LIKE '%{$search}%')" : '';
$medicines = PmsDB::fetchAll("
    SELECT m.id, m.name, m.generic_name, m.dosage_form, m.strength, m.unit,
           m.selling_rate, m.reorder_level, m.is_schedule_h,
           COALESCE(s.qty, 0) as stock_qty,
           s.earliest_expiry
    FROM pms_medicines m
    LEFT JOIN (
        SELECT medicine_id,
               SUM(quantity) qty,
               MIN(expiry_date) earliest_expiry
        FROM pms_stock WHERE quantity > 0
        GROUP BY medicine_id
    ) s ON m.id = s.medicine_id
    WHERE m.is_active = 1 {$where}
    ORDER BY m.name
");

require_once __DIR__ . '/../../includes/layout.header.php';
?>

<div class="card">
  <div class="card-header" style="flex-wrap:wrap;gap:12px">
    <div>
      <div class="card-title">Inventory Overview</div>
      <div class="card-subtitle"><?= count($medicines) ?> medicines tracked</div>
    </div>
    <div style="display:flex;gap:8px" class="no-print">
      <button onclick="window.print()" class="btn btn-secondary btn-sm">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;margin-right:4px"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
        Print Report
      </button>
      <a href="<?= PMS_URL ?>ajax/export.ajax.php?type=inventory" class="btn btn-success btn-sm">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;margin-right:4px"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Export Excel
      </a>
      <a href="<?= PMS_URL ?>modules/inventory/bulk_upload.php" class="btn btn-success btn-sm">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;margin-right:4px"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        Bulk Upload
      </a>
      <a href="<?= PMS_URL ?>modules/management/drugs.php" class="btn btn-primary btn-sm">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;margin-right:4px"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Add Medicine
      </a>
      <a href="<?= PMS_URL ?>modules/inventory/add_stock.php" class="btn btn-secondary btn-sm">Add Stock</a>
    </div>
  </div>

  <!-- Search -->
  <form method="GET" class="no-print" style="margin-bottom:18px">
    <div style="display:flex;gap:10px">
      <input type="text" name="q" class="form-control" placeholder="Search medicine name or generic name…"
             value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" style="max-width:380px">
      <button type="submit" class="btn btn-primary btn-sm">Search</button>
      <?php if ($search): ?><a href="?" class="btn btn-secondary btn-sm">Clear</a><?php endif; ?>
    </div>
  </form>

  <div class="table-wrap">
    <table class="pms-table">
      <thead>
        <tr>
          <th>#</th><th>Medicine</th><th>Form / Strength</th>
          <th>Stock Qty</th><th>Rate</th><th>Earliest Expiry</th>
          <th>Status</th><th class="no-print">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($medicines)): ?>
        <tr><td colspan="8" style="text-align:center;padding:32px;color:var(--text-muted)">No medicines found</td></tr>
      <?php else: foreach ($medicines as $i => $m):
        $qty = (int)$m['stock_qty'];
        $isLow = $qty <= (int)$m['reorder_level'];
        $isOut = $qty === 0;
        $expBadge = ''; $expWarn = false;
        if ($m['earliest_expiry']) {
            $days = (strtotime($m['earliest_expiry']) - time()) / 86400;
            $expWarn = $days <= 30;
        }
      ?>
        <tr>
          <td style="color:var(--text-muted)"><?= $i+1 ?></td>
          <td>
            <strong><?= htmlspecialchars($m['name']) ?></strong>
            <?php if ($m['generic_name']): ?><br><span style="font-size:.75rem;color:var(--text-muted)"><?= htmlspecialchars($m['generic_name']) ?></span><?php endif; ?>
            <?php if ($m['is_schedule_h']): ?><span class="badge badge-warning" style="margin-left:4px">Sch-H</span><?php endif; ?>
          </td>
          <td style="color:var(--text-secondary)"><?= htmlspecialchars($m['dosage_form'] . ' ' . $m['strength']) ?></td>
          <td>
            <span style="font-family:var(--font-mono);font-weight:700;color:<?= $isOut ? 'var(--danger)' : ($isLow ? 'var(--accent)' : 'var(--secondary)') ?>">
              <?= number_format($qty) ?> <?= htmlspecialchars($m['unit']) ?>
            </span>
            <?php if ($isOut): ?><br><span class="badge badge-danger" style="font-size:.68rem">Out of Stock</span>
            <?php elseif ($isLow): ?><br><span class="badge badge-warning" style="font-size:.68rem">Low Stock</span><?php endif; ?>
          </td>
          <td>₹<?= number_format($m['selling_rate'], 2) ?></td>
          <td>
            <?php if ($m['earliest_expiry']): ?>
              <span style="color:<?= $expWarn ? 'var(--danger)' : 'inherit' ?>">
                <?= date('M Y', strtotime($m['earliest_expiry'])) ?>
                <?php if ($expWarn): ?>⚠<?php endif; ?>
              </span>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td>
            <?php if ($isOut): ?>
              <span class="badge badge-danger">Out</span>
            <?php elseif ($isLow): ?>
              <span class="badge badge-warning">Low</span>
            <?php else: ?>
              <span class="badge badge-success">OK</span>
            <?php endif; ?>
          </td>
          <td class="no-print">
            <a href="<?= PMS_URL ?>modules/inventory/stock_detail.php?id=<?= $m['id'] ?>" class="btn btn-secondary btn-sm">Batches</a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<style>
@media print {
  body { background: #fff !important; color: #000 !important; }
  .no-print { display: none !important; }
  .card { border: none !important; box-shadow: none !important; padding: 0 !important; }
  .pms-table th, .pms-table td { border-bottom: 1px solid #ccc !important; padding: 6px 10px !important; }
}
</style>

<?php require_once __DIR__ . '/../../includes/layout.footer.php'; ?>
