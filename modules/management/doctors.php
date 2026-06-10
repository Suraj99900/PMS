<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';

PmsSession::requireLogin();

$pageTitle = 'Doctor Directory';
$activeNav = 'doctors';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id        = (int)($_POST['id'] ?? 0);
    $name      = PmsDB::escape(trim($_POST['name'] ?? ''));
    $specialty = PmsDB::escape(trim($_POST['specialty'] ?? ''));
    $phone     = PmsDB::escape(trim($_POST['phone'] ?? ''));
    $license   = PmsDB::escape(trim($_POST['license_no'] ?? ''));
    if ($id) {
        PmsDB::query("UPDATE pms_doctors SET name='{$name}', specialty='{$specialty}', phone='{$phone}', license_no='{$license}' WHERE id={$id}");
        $msg = 'Doctor details updated successfully.';
    } else {
        PmsDB::query("INSERT INTO pms_doctors (name, specialty, phone, license_no) VALUES ('{$name}', '{$specialty}', '{$phone}', '{$license}')");
        $msg = 'Doctor added successfully.';
    }
}

if (isset($_GET['toggle'])) {
    $tId = (int)$_GET['toggle'];
    PmsDB::query("UPDATE pms_doctors SET is_active=1-is_active WHERE id={$tId}");
    header('Location: ' . PMS_URL . 'modules/management/doctors.php');
    exit;
}

$editDoc = isset($_GET['edit']) ? PmsDB::fetchOne("SELECT * FROM pms_doctors WHERE id=".(int)$_GET['edit']) : null;
$doctors = PmsDB::fetchAll("SELECT * FROM pms_doctors ORDER BY name");

require_once __DIR__ . '/../../includes/layout.header.php';
?>

<?php if ($msg): ?>
  <div class="alert alert-success" style="margin-bottom:20px;display:flex;align-items:center;gap:8px">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
    <?= htmlspecialchars($msg) ?>
  </div>
<?php endif; ?>

<div class="doctor-container" style="display:grid;grid-template-columns:1fr 380px;gap:20px;align-items:start">
  
  <!-- Doctor List Card -->
  <div class="card">
    <div class="card-header" style="margin-bottom:16px">
      <div>
        <div class="card-title">Prescribing Doctors</div>
        <div class="card-subtitle"><?= count($doctors) ?> doctors registered</div>
      </div>
      <div style="display:flex;gap:8px" class="no-print">
        <button onclick="window.print()" class="btn btn-secondary btn-sm">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;margin-right:4px"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
          Print List
        </button>
        <a href="<?= PMS_URL ?>ajax/export.ajax.php?type=doctors" class="btn btn-success btn-sm">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;margin-right:4px"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Export Excel
        </a>
      </div>
    </div>
    
    <div class="table-wrap">
      <table class="pms-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Name</th>
            <th>Specialty</th>
            <th>Phone</th>
            <th>License No</th>
            <th>Status</th>
            <th class="no-print"></th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($doctors)): ?>
          <tr><td colspan="7" style="text-align:center;padding:32px;color:var(--text-muted)">No doctors added yet</td></tr>
        <?php else: foreach ($doctors as $i => $d): ?>
          <tr>
            <td style="color:var(--text-muted)"><?= $i+1 ?></td>
            <td><strong><?= htmlspecialchars($d['name']) ?></strong></td>
            <td><span class="badge badge-info"><?= htmlspecialchars($d['specialty'] ?: 'General Practice') ?></span></td>
            <td><?= htmlspecialchars($d['phone'] ?: '—') ?></td>
            <td><span class="mono" style="font-size:.8rem"><?= htmlspecialchars($d['license_no'] ?: '—') ?></span></td>
            <td>
              <span class="badge badge-<?= $d['is_active'] ? 'success' : 'danger' ?>">
                <?= $d['is_active'] ? 'Active' : 'Inactive' ?>
              </span>
            </td>
            <td class="no-print" style="text-align:right">
              <a href="?edit=<?= $d['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
              <a href="?toggle=<?= $d['id'] ?>" class="btn btn-sm <?= $d['is_active'] ? 'btn-danger' : 'btn-success' ?>" onclick="return confirm('Change status of <?= htmlspecialchars(addslashes($d['name'])) ?>?')"><?= $d['is_active'] ? 'Disable' : 'Enable' ?></a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Form Card -->
  <div class="card no-print">
    <div class="card-title" style="margin-bottom:18px"><?= $editDoc ? 'Edit Doctor Details' : 'Add New Doctor' ?></div>
    <form method="POST">
      <?php if ($editDoc): ?><input type="hidden" name="id" value="<?= $editDoc['id'] ?>"><?php endif; ?>
      
      <div class="form-group">
        <label class="form-label">Doctor Name *</label>
        <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($editDoc['name'] ?? '') ?>" placeholder="e.g. Dr. John Doe">
      </div>
      
      <div class="form-group">
        <label class="form-label">Specialty</label>
        <input type="text" name="specialty" class="form-control" value="<?= htmlspecialchars($editDoc['specialty'] ?? '') ?>" placeholder="e.g. Pediatrics, Cardiology">
      </div>
      
      <div class="form-group">
        <label class="form-label">Phone Number</label>
        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($editDoc['phone'] ?? '') ?>" placeholder="Contact number">
      </div>
      
      <div class="form-group">
        <label class="form-label">Medical License No</label>
        <input type="text" name="license_no" class="form-control" value="<?= htmlspecialchars($editDoc['license_no'] ?? '') ?>" placeholder="License/Registration No.">
      </div>
      
      <div style="display:flex;gap:8px;margin-top:20px">
        <button type="submit" class="btn btn-primary"><?= $editDoc ? 'Save Changes' : 'Register Doctor' ?></button>
        <?php if ($editDoc): ?>
          <a href="?" class="btn btn-secondary">Cancel</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<style>
@media print {
  body { background: #fff !important; color: #000 !important; }
  .no-print { display: none !important; }
  .card { border: none !important; box-shadow: none !important; padding: 0 !important; }
  .doctor-container { display: block !important; }
  .pms-table th, .pms-table td { border-bottom: 1px solid #ccc !important; padding: 6px 10px !important; }
}
</style>

<?php require_once __DIR__ . '/../../includes/layout.footer.php'; ?>
