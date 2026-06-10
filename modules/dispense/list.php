<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';

// Handle Mark Paid action
if (isset($_GET['mark_paid']) && is_numeric($_GET['mark_paid'])) {
    $id = (int)$_GET['mark_paid'];
    PmsDB::query("UPDATE pms_dispense SET payment_mode = 'cash' WHERE id = {$id} AND payment_mode = 'credit'");
    header("Location: " . PMS_URL . "modules/dispense/list.php");
    exit;
}

$pageTitle = 'All Bills'; $activeNav = 'dispense';
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$whereClause = "1=1";
if ($filter === 'pending') {
    $whereClause = "(d.status = 'pending' OR d.payment_mode = 'credit')";
}

$bills = PmsDB::fetchAll("SELECT d.*, u.name as pharmacist FROM pms_dispense d LEFT JOIN pms_users u ON d.created_by=u.id WHERE {$whereClause} ORDER BY d.created_at DESC LIMIT 500");
require_once __DIR__ . '/../../includes/layout.header.php';
?>
<div class="card">
  <div class="card-header">
    <div class="card-title">All Dispense Bills</div>
    <div style="display:flex;gap:10px">
      <a href="?filter=all" class="btn btn-<?= $filter === 'all' ? 'primary' : 'secondary' ?> btn-sm">All Bills</a>
      <a href="?filter=pending" class="btn btn-<?= $filter === 'pending' ? 'warning' : 'secondary' ?> btn-sm">Pending / Unpaid</a>
      <button class="btn btn-secondary btn-sm" onclick="window.print()">Print List</button>
      <a href="<?= PMS_URL ?>modules/dispense/index.php" class="btn btn-primary btn-sm">+ New Bill</a>
    </div>
  </div>
  <style>
    @media print {
      body * { visibility: hidden; }
      .card, .card * { visibility: visible; }
      .card { position: absolute; left: 0; top: 0; width: 100%; border: none; box-shadow: none; }
      .btn, .actions-col { display: none !important; }
      a { text-decoration: none !important; color: #000 !important; }
    }
  </style>
  <div class="table-wrap">
    <table class="pms-table">
      <thead><tr><th>Bill No</th><th>Patient</th><th>Date & Time</th><th>Amount</th><th>Mode</th><th>Status</th><th>Pharmacist</th><th class="actions-col">Action</th></tr></thead>
      <tbody>
      <?php if (empty($bills)): ?>
        <tr><td colspan="8" style="text-align:center;padding:32px;color:var(--text-muted)">No bills found</td></tr>
      <?php else: foreach ($bills as $b):
        $statusKey = strtolower(trim($b['status']));
        $modeKey = strtolower(trim($b['payment_mode']));
        $sc = ['completed'=>'success','cancelled'=>'danger','refunded'=>'warning','pending'=>'muted','draft'=>'warning'][$statusKey] ?? 'muted';
      ?>
        <tr>
          <td><a href="<?= PMS_URL ?>modules/dispense/viewDrugDispenseNew.php?iDispenseID=<?= $b['id'] ?>" class="mono" style="font-weight:700;color:var(--primary);text-decoration:none;border-bottom:1px dashed var(--primary-light)"><?= htmlspecialchars($b['bill_no']) ?></a></td>
          <td><?= htmlspecialchars($b['patient_name'] ?: 'Walk-in') ?></td>
          <td style="font-size:.8rem"><?= date('d M Y, h:i A', strtotime($b['created_at'])) ?></td>
          <td><strong>₹<?= number_format($b['grand_total'], 2) ?></strong></td>
          <td><span class="badge badge-<?= $modeKey === 'credit' ? 'danger' : 'info' ?>"><?= ucfirst($b['payment_mode']) ?></span></td>
          <td><span class="badge badge-<?= $sc ?>"><?= ucfirst($b['status']) ?></span></td>
          <td style="color:var(--text-muted);font-size:.8rem"><?= htmlspecialchars($b['pharmacist'] ?? '—') ?></td>
          <td class="actions-col">
            <?php if ($statusKey === 'draft' || $statusKey === 'pending'): ?>
              <a href="<?= PMS_URL ?>modules/dispense/index.php?id=<?= $b['id'] ?>" class="btn btn-warning btn-sm" style="padding:2px 6px; font-size:11px;">Open Draft</a>
            <?php elseif ($statusKey === 'completed'): ?>
              <a href="<?= PMS_URL ?>modules/dispense/viewDrugDispenseNew.php?iDispenseID=<?= $b['id'] ?>" class="btn btn-info btn-sm" style="padding:2px 6px; font-size:11px; margin-right:4px;">View</a>
              <a href="<?= PMS_URL ?>modules/dispense/print_bill.php?id=<?= $b['id'] ?>" target="_blank" class="btn btn-secondary btn-sm" style="padding:2px 6px; font-size:11px; margin-right:4px;">Print</a>
              <?php if ($modeKey === 'credit'): ?>
                <a href="?mark_paid=<?= $b['id'] ?>" class="btn btn-success btn-sm" style="padding:2px 6px; font-size:11px;" onclick="return confirm('Mark this bill as paid (Cash)?');">Mark Paid</a>
              <?php endif; ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/layout.footer.php'; ?>
