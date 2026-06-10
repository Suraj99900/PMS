<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';

PmsSession::requireLogin();

$pageTitle = 'Patient Registry';
$activeNav = 'patients';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id      = (int)($_POST['id'] ?? 0);
    $name    = PmsDB::escape(trim($_POST['name'] ?? ''));
    $uhid    = PmsDB::escape(trim($_POST['uhid'] ?? ''));
    $age     = (int)($_POST['age'] ?? 0);
    $gender  = PmsDB::escape($_POST['gender'] ?? 'M');
    $phone   = PmsDB::escape(trim($_POST['phone'] ?? ''));
    $address = PmsDB::escape(trim($_POST['address'] ?? ''));
    
    if (!$uhid) {
        // Auto generate UHID if empty
        $last = PmsDB::fetchOne("SELECT uhid FROM pms_patients ORDER BY id DESC LIMIT 1");
        $num  = $last ? intval(substr($last['uhid'], 10)) + 1 : 1;
        $uhid = 'UHID-' . date('Y') . '-' . str_pad($num, 4, '0', STR_PAD_LEFT);
    }

    if ($id) {
        PmsDB::query("UPDATE pms_patients SET name='{$name}', uhid='{$uhid}', age={$age}, gender='{$gender}', phone='{$phone}', address='{$address}' WHERE id={$id}");
        $msg = 'Patient details updated successfully.';
    } else {
        PmsDB::query("INSERT INTO pms_patients (uhid, name, age, gender, phone, address) VALUES ('{$uhid}', '{$name}', {$age}, '{$gender}', '{$phone}', '{$address}')");
        $msg = 'Patient registered successfully.';
    }
}

$editPt = isset($_GET['edit']) ? PmsDB::fetchOne("SELECT * FROM pms_patients WHERE id=".(int)$_GET['edit']) : null;
$search = PmsDB::escape(trim($_GET['q'] ?? ''));
$where  = $search ? "WHERE name LIKE '%{$search}%' OR uhid LIKE '%{$search}%' OR phone LIKE '%{$search}%'" : '';
$patients = PmsDB::fetchAll("SELECT * FROM pms_patients {$where} ORDER BY id DESC");

require_once __DIR__ . '/../../includes/layout.header.php';
?>

<?php if ($msg): ?>
  <div class="alert alert-success" style="margin-bottom:20px;display:flex;align-items:center;gap:8px">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
    <?= htmlspecialchars($msg) ?>
  </div>
<?php endif; ?>

<div class="patient-container" style="display:grid;grid-template-columns:1fr 380px;gap:20px;align-items:start">
  
  <!-- Patient Directory Card -->
  <div class="card">
    <div class="card-header" style="margin-bottom:16px;flex-wrap:wrap;gap:12px">
      <div>
        <div class="card-title">Registered Patient Directory</div>
        <div class="card-subtitle"><?= count($patients) ?> patients matching filter</div>
      </div>
      <div style="display:flex;gap:8px" class="no-print">
        <button onclick="window.print()" class="btn btn-secondary btn-sm">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;margin-right:4px"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
          Print Directory
        </button>
        <a href="<?= PMS_URL ?>ajax/export.ajax.php?type=patients" class="btn btn-success btn-sm">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;margin-right:4px"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Export Excel
        </a>
      </div>
    </div>

    <!-- Search Form -->
    <form method="GET" class="no-print" style="display:flex;gap:8px;margin-bottom:18px">
      <input type="text" name="q" class="form-control" placeholder="Search by name, UHID, phone…" value="<?= htmlspecialchars($search) ?>" style="max-width:320px">
      <button type="submit" class="btn btn-primary btn-sm">Search</button>
      <?php if ($search): ?>
        <a href="?" class="btn btn-secondary btn-sm">Clear</a>
      <?php endif; ?>
    </form>
    
    <div class="table-wrap">
      <table class="pms-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Patient Details</th>
            <th>UHID</th>
            <th>Age/Sex</th>
            <th>Phone</th>
            <th>Reg. Date</th>
            <th class="no-print"></th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($patients)): ?>
          <tr><td colspan="7" style="text-align:center;padding:32px;color:var(--text-muted)">No registered patients found.</td></tr>
        <?php else: foreach ($patients as $i => $p): ?>
          <tr>
            <td style="color:var(--text-muted)"><?= $i+1 ?></td>
            <td>
              <strong><?= htmlspecialchars($p['name']) ?></strong>
              <br><span style="font-size:.72rem;color:var(--text-muted)"><?= htmlspecialchars($p['address'] ?: 'No address specified') ?></span>
            </td>
            <td><span class="mono" style="font-size:.82rem"><?= htmlspecialchars($p['uhid']) ?></span></td>
            <td><?= htmlspecialchars($p['age'] ?: '—') ?> Yrs / <?= $p['gender'] ?></td>
            <td><?= htmlspecialchars($p['phone'] ?: '—') ?></td>
            <td style="font-size:.8rem"><?= date('d-M-Y', strtotime($p['created_at'])) ?></td>
            <td class="no-print" style="text-align:right">
              <a href="?edit=<?= $p['id'] ?>" class="btn btn-secondary btn-sm">Edit Details</a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Form Card -->
  <div class="card no-print">
    <div class="card-title" style="margin-bottom:18px"><?= $editPt ? 'Edit Patient Information' : 'Register New Patient' ?></div>
    <form method="POST">
      <?php if ($editPt): ?><input type="hidden" name="id" value="<?= $editPt['id'] ?>"><?php endif; ?>
      
      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($editPt['name'] ?? '') ?>" placeholder="Patient full name">
      </div>
      
      <div class="form-group">
        <label class="form-label">UHID (Hospital ID)</label>
        <input type="text" name="uhid" class="form-control" value="<?= htmlspecialchars($editPt['uhid'] ?? '') ?>" placeholder="Leave blank to auto-generate">
      </div>
      
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Age (Years)</label>
          <input type="number" name="age" class="form-control" value="<?= htmlspecialchars($editPt['age'] ?? '') ?>" placeholder="Age">
        </div>
        <div class="form-group">
          <label class="form-label">Gender</label>
          <select name="gender" class="form-control">
            <option value="M" <?= ($editPt['gender'] ?? 'M') === 'M' ? 'selected' : '' ?>>Male</option>
            <option value="F" <?= ($editPt['gender'] ?? 'M') === 'F' ? 'selected' : '' ?>>Female</option>
            <option value="O" <?= ($editPt['gender'] ?? 'M') === 'O' ? 'selected' : '' ?>>Other</option>
          </select>
        </div>
      </div>
      
      <div class="form-group">
        <label class="form-label">Phone Number</label>
        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($editPt['phone'] ?? '') ?>" placeholder="Mobile number">
      </div>
      
      <div class="form-group">
        <label class="form-label">Address</label>
        <textarea name="address" class="form-control" rows="3" placeholder="Residential address"><?= htmlspecialchars($editPt['address'] ?? '') ?></textarea>
      </div>
      
      <div style="display:flex;gap:8px;margin-top:20px">
        <button type="submit" class="btn btn-primary"><?= $editPt ? 'Update Patient' : 'Register Patient' ?></button>
        <?php if ($editPt): ?>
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
  .patient-container { display: block !important; }
  .pms-table th, .pms-table td { border-bottom: 1px solid #ccc !important; padding: 6px 10px !important; }
}
</style>

<?php require_once __DIR__ . '/../../includes/layout.footer.php'; ?>
