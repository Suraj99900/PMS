<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';
$pageTitle = 'Vendor Management'; $activeNav = 'vendors';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = (int)($_POST['id'] ?? 0);
    $name = PmsDB::escape(trim($_POST['name'] ?? ''));
    $cp   = PmsDB::escape(trim($_POST['contact_person'] ?? ''));
    $ph   = PmsDB::escape(trim($_POST['phone'] ?? ''));
    $em   = PmsDB::escape(trim($_POST['email'] ?? ''));
    $gst  = PmsDB::escape(trim($_POST['gst_no'] ?? ''));
    $dl   = PmsDB::escape(trim($_POST['dl_no'] ?? ''));
    $bank = PmsDB::escape(trim($_POST['bank_details'] ?? ''));
    if ($id) {
        PmsDB::query("UPDATE pms_vendors SET name='{$name}',contact_person='{$cp}',phone='{$ph}',email='{$em}',gst_no='{$gst}',dl_no='{$dl}',bank_details='{$bank}' WHERE id={$id}");
        $msg = 'Vendor updated.';
    } else {
        PmsDB::query("INSERT INTO pms_vendors (name,contact_person,phone,email,gst_no,dl_no,bank_details) VALUES ('{$name}','{$cp}','{$ph}','{$em}','{$gst}','{$dl}','{$bank}')");
        $msg = 'Vendor added.';
    }
}
$editV   = isset($_GET['edit']) ? PmsDB::fetchOne("SELECT * FROM pms_vendors WHERE id=".(int)$_GET['edit']) : null;
$vendors = PmsDB::fetchAll("SELECT * FROM pms_vendors WHERE is_active=1 ORDER BY name");
require_once __DIR__ . '/../../includes/layout.header.php';
?>
<?php if ($msg): ?><div class="alert alert-success"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg><?= $msg ?></div><?php endif; ?>
<div style="display:grid;grid-template-columns:1fr 360px;gap:20px;align-items:start">
<div class="card">
  <div class="card-title" style="margin-bottom:16px">Vendors / Suppliers</div>
  <div class="table-wrap">
    <table class="pms-table">
      <thead><tr><th>#</th><th>Vendor Name</th><th>Contact</th><th>Phone</th><th>GST No</th><th>DL No</th><th></th></tr></thead>
      <tbody>
      <?php if (empty($vendors)): ?>
        <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--text-muted)">No vendors yet</td></tr>
      <?php else: foreach ($vendors as $i => $v): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td><strong><?= htmlspecialchars($v['name']) ?></strong></td>
          <td><?= htmlspecialchars($v['contact_person'] ?: '—') ?></td>
          <td><?= htmlspecialchars($v['phone'] ?: '—') ?></td>
          <td><span class="mono"><?= htmlspecialchars($v['gst_no'] ?: '—') ?></span></td>
          <td><span class="mono"><?= htmlspecialchars($v['dl_no'] ?: '—') ?></span></td>
          <td><a href="?edit=<?= $v['id'] ?>" class="btn btn-secondary btn-sm">Edit</a></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<div class="card" style="position:sticky;top:80px">
  <div class="card-title" style="margin-bottom:18px"><?= $editV ? 'Edit Vendor' : 'Add Vendor' ?></div>
  <form method="POST">
    <?php if ($editV): ?><input type="hidden" name="id" value="<?= $editV['id'] ?>"><?php endif; ?>
    <div class="form-group"><label class="form-label">Vendor Name *</label><input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($editV['name'] ?? '') ?>"></div>
    <div class="form-group"><label class="form-label">Contact Person</label><input type="text" name="contact_person" class="form-control" value="<?= htmlspecialchars($editV['contact_person'] ?? '') ?>"></div>
    <div class="form-row">
      <div class="form-group"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($editV['phone'] ?? '') ?>"></div>
      <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($editV['email'] ?? '') ?>"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label class="form-label">GST No</label><input type="text" name="gst_no" class="form-control" value="<?= htmlspecialchars($editV['gst_no'] ?? '') ?>"></div>
      <div class="form-group"><label class="form-label">Drug License No</label><input type="text" name="dl_no" class="form-control" value="<?= htmlspecialchars($editV['dl_no'] ?? '') ?>"></div>
    </div>
    <div class="form-group"><label class="form-label">Vendor Bank Details</label><textarea name="bank_details" class="form-control" rows="2" placeholder="Account No, IFSC, Bank Name..."><?= htmlspecialchars($editV['bank_details'] ?? '') ?></textarea></div>
    <div style="display:flex;gap:8px">
      <button type="submit" class="btn btn-primary"><?= $editV ? 'Update' : 'Add Vendor' ?></button>
      <?php if ($editV): ?><a href="?" class="btn btn-secondary">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>
</div>
<?php require_once __DIR__ . '/../../includes/layout.footer.php'; ?>
