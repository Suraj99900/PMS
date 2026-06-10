<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';

$pageTitle = 'Drug Management';
$activeNav = 'drugs';

// Handle add/edit POST
$msg = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $fields = [
        'name'          => PmsDB::escape(trim($_POST['name'] ?? '')),
        'generic_name'  => PmsDB::escape(trim($_POST['generic_name'] ?? '')),
        'dosage_form'   => PmsDB::escape(trim($_POST['dosage_form'] ?? '')),
        'strength'      => PmsDB::escape(trim($_POST['strength'] ?? '')),
        'category'      => PmsDB::escape(trim($_POST['category'] ?? '')),
        'unit'          => PmsDB::escape(trim($_POST['unit'] ?? 'Nos')),
        'purchase_rate' => floatval($_POST['purchase_rate'] ?? 0),
        'selling_rate'  => floatval($_POST['selling_rate'] ?? 0),
        'gst_percent'   => floatval($_POST['gst_percent'] ?? 0),
        'reorder_level' => (int)($_POST['reorder_level'] ?? 0),
        'is_schedule_h' => isset($_POST['is_schedule_h']) ? 1 : 0,
        'requires_prescription' => isset($_POST['requires_prescription']) ? 1 : 0,
    ];
    if (!$fields['name']) { $error = 'Medicine name is required.'; }
    else {
        if ($id) {
            $set = implode(', ', array_map(fn($k,$v) => is_string($v) ? "{$k}='{$v}'" : "{$k}={$v}", array_keys($fields), $fields));
            PmsDB::query("UPDATE pms_medicines SET {$set} WHERE id={$id}");
            $msg = 'Medicine updated.';
        } else {
            $cols = implode(',', array_keys($fields));
            $vals = implode(',', array_map(fn($v) => is_string($v) ? "'{$v}'" : $v, $fields));
            PmsDB::query("INSERT INTO pms_medicines ({$cols}) VALUES ({$vals})");
            $msg = 'Medicine added.';
        }
    }
}

$editMed = isset($_GET['edit']) ? PmsDB::fetchOne("SELECT * FROM pms_medicines WHERE id=" . (int)$_GET['edit']) : null;
$medicines = PmsDB::fetchAll("SELECT * FROM pms_medicines WHERE is_active=1 ORDER BY name");
require_once __DIR__ . '/../../includes/layout.header.php';
?>

<?php if ($msg): ?><div class="alert alert-success"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/></svg><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 400px;gap:20px;align-items:start">

<!-- Medicine List -->
<div class="card">
  <div class="card-header">
    <div class="card-title">Medicine Master</div>
    <span class="badge badge-info"><?= count($medicines) ?> records</span>
  </div>
  <div class="table-wrap">
    <table class="pms-table">
      <thead><tr><th>#</th><th>Name</th><th>Form</th><th>Rate</th><th>GST</th><th>Reorder</th><th></th></tr></thead>
      <tbody>
      <?php if (empty($medicines)): ?>
        <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--text-muted)">No medicines yet. Add one →</td></tr>
      <?php else: foreach ($medicines as $i => $m): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td>
            <strong><?= htmlspecialchars($m['name']) ?></strong>
            <?php if ($m['is_schedule_h']): ?><span class="badge badge-warning" style="margin-left:4px">H</span><?php endif; ?>
            <?php if ($m['requires_prescription']): ?><span class="badge badge-info" style="margin-left:2px">Rx</span><?php endif; ?>
          </td>
          <td style="color:var(--text-secondary)"><?= htmlspecialchars($m['dosage_form'] . ' ' . $m['strength']) ?></td>
          <td>₹<?= number_format($m['selling_rate'], 2) ?></td>
          <td><?= $m['gst_percent'] ?>%</td>
          <td><?= $m['reorder_level'] ?></td>
          <td>
            <a href="?edit=<?= $m['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
            <a href="?deactivate=<?= $m['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Deactivate this medicine?')">×</a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add/Edit Form -->
<div class="card" style="position:sticky;top:80px">
  <div class="card-title" style="margin-bottom:18px"><?= $editMed ? 'Edit Medicine' : 'Add New Medicine' ?></div>
  <form method="POST">
    <?php if ($editMed): ?><input type="hidden" name="id" value="<?= $editMed['id'] ?>"><?php endif; ?>
    <div class="form-group">
      <label class="form-label">Medicine Name *</label>
      <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($editMed['name'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label class="form-label">Generic Name</label>
      <input type="text" name="generic_name" class="form-control" value="<?= htmlspecialchars($editMed['generic_name'] ?? '') ?>">
    </div>
    <div class="form-row">
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label">Dosage Form</label>
        <select name="dosage_form" class="form-control">
          <?php foreach (['Tablet','Capsule','Syrup','Injection','Cream','Ointment','Drops','Inhaler','Powder','Suspension','Other'] as $f): ?>
            <option value="<?= $f ?>" <?= ($editMed['dosage_form'] ?? '') === $f ? 'selected' : '' ?>><?= $f ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label">Strength</label>
        <input type="text" name="strength" class="form-control" placeholder="500mg, 5ml" value="<?= htmlspecialchars($editMed['strength'] ?? '') ?>">
      </div>
    </div>
    <div class="form-row" style="margin-top:16px">
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label">Unit</label>
        <select name="unit" class="form-control">
          <?php foreach (['Nos','Strip','Box','Vial','Bottle','Tube','Sachet'] as $u): ?>
            <option value="<?= $u ?>" <?= ($editMed['unit'] ?? 'Nos') === $u ? 'selected' : '' ?>><?= $u ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label">Category</label>
        <input type="text" name="category" class="form-control" value="<?= htmlspecialchars($editMed['category'] ?? '') ?>">
      </div>
    </div>
    <div class="form-row" style="margin-top:16px">
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label">Purchase Rate</label>
        <input type="number" name="purchase_rate" class="form-control" step="0.01" value="<?= $editMed['purchase_rate'] ?? '0' ?>">
      </div>
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label">Selling Rate</label>
        <input type="number" name="selling_rate" class="form-control" step="0.01" value="<?= $editMed['selling_rate'] ?? '0' ?>">
      </div>
    </div>
    <div class="form-row" style="margin-top:16px">
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label">GST %</label>
        <select name="gst_percent" class="form-control">
          <?php foreach ([0, 5, 12, 18, 28] as $g): ?>
            <option value="<?= $g ?>" <?= ($editMed['gst_percent'] ?? 0) == $g ? 'selected' : '' ?>><?= $g ?>%</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label">Reorder Level</label>
        <input type="number" name="reorder_level" class="form-control" value="<?= $editMed['reorder_level'] ?? '0' ?>">
      </div>
    </div>
    <div style="display:flex;gap:16px;margin-top:16px;margin-bottom:18px">
      <label style="display:flex;align-items:center;gap:6px;font-size:.84rem;cursor:pointer">
        <input type="checkbox" name="is_schedule_h" <?= !empty($editMed['is_schedule_h']) ? 'checked' : '' ?>>
        Schedule H
      </label>
      <label style="display:flex;align-items:center;gap:6px;font-size:.84rem;cursor:pointer">
        <input type="checkbox" name="requires_prescription" <?= !empty($editMed['requires_prescription']) ? 'checked' : '' ?>>
        Requires Rx
      </label>
    </div>
    <div style="display:flex;gap:8px">
      <button type="submit" class="btn btn-primary"><?= $editMed ? 'Update' : 'Add Medicine' ?></button>
      <?php if ($editMed): ?><a href="?" class="btn btn-secondary">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>

</div>

<?php
// Handle deactivate
if (isset($_GET['deactivate'])) {
    $dId = (int)$_GET['deactivate'];
    PmsDB::query("UPDATE pms_medicines SET is_active=0 WHERE id={$dId}");
    header('Location: ' . PMS_URL . 'modules/management/drugs.php?msg=deactivated');
    exit;
}
require_once __DIR__ . '/../../includes/layout.footer.php'; ?>
