<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';
$pageTitle = 'User Management'; $activeNav = 'users';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = PmsDB::escape(trim($_POST['name'] ?? ''));
    $email = PmsDB::escape(trim($_POST['email'] ?? ''));
    $uname = PmsDB::escape(trim($_POST['username'] ?? ''));
    $role  = PmsDB::escape($_POST['role'] ?? 'pharmacist');
    $pass  = PmsDB::escape(password_hash($_POST['password'] ?? 'Pharma@123', PASSWORD_BCRYPT, ['cost'=>12]));
    $id    = (int)($_POST['id'] ?? 0);
    if ($id) {
        PmsDB::query("UPDATE pms_users SET name='{$name}',email='{$email}',username='{$uname}',role='{$role}' WHERE id={$id}");
        $msg = 'User updated.';
    } else {
        PmsDB::query("INSERT INTO pms_users (name,email,username,password_hash,role) VALUES ('{$name}','{$email}','{$uname}','{$pass}','{$role}')");
        $msg = 'User created. Default password: Pharma@123';
    }
}
if (isset($_GET['toggle'])) {
    $tId = (int)$_GET['toggle'];
    PmsDB::query("UPDATE pms_users SET is_active=1-is_active WHERE id={$tId}");
    header('Location: ' . PMS_URL . 'modules/management/users.php'); exit;
}
$editUser = isset($_GET['edit']) ? PmsDB::fetchOne("SELECT * FROM pms_users WHERE id=".(int)$_GET['edit']) : null;
$users    = PmsDB::fetchAll("SELECT * FROM pms_users ORDER BY created_at DESC");
require_once __DIR__ . '/../../includes/layout.header.php';
?>
<?php if ($msg): ?><div class="alert alert-success"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<div style="display:grid;grid-template-columns:1fr 360px;gap:20px;align-items:start">
<div class="card">
  <div class="card-title" style="margin-bottom:16px">System Users</div>
  <div class="table-wrap">
    <table class="pms-table">
      <thead><tr><th>#</th><th>Name</th><th>Username</th><th>Role</th><th>Last Login</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($users as $i => $u): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td><?= htmlspecialchars($u['name']) ?><br><span style="font-size:.72rem;color:var(--text-muted)"><?= htmlspecialchars($u['email']) ?></span></td>
          <td><span class="mono"><?= htmlspecialchars($u['username']) ?></span></td>
          <td><span class="badge badge-info"><?= ucfirst($u['role']) ?></span></td>
          <td style="font-size:.78rem;color:var(--text-muted)"><?= $u['last_login'] ? date('d M Y', strtotime($u['last_login'])) : 'Never' ?></td>
          <td><span class="badge badge-<?= $u['is_active'] ? 'success' : 'danger' ?>"><?= $u['is_active'] ? 'Active' : 'Inactive' ?></span></td>
          <td>
            <a href="?edit=<?= $u['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
            <a href="?toggle=<?= $u['id'] ?>" class="btn btn-sm <?= $u['is_active'] ? 'btn-danger' : 'btn-success' ?>" onclick="return confirm('Toggle status?')"><?= $u['is_active'] ? 'Disable' : 'Enable' ?></a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<div class="card" style="position:sticky;top:80px">
  <div class="card-title" style="margin-bottom:18px"><?= $editUser ? 'Edit User' : 'Add User' ?></div>
  <form method="POST">
    <?php if ($editUser): ?><input type="hidden" name="id" value="<?= $editUser['id'] ?>"><?php endif; ?>
    <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($editUser['name'] ?? '') ?>"></div>
    <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($editUser['email'] ?? '') ?>"></div>
    <div class="form-group"><label class="form-label">Username *</label><input type="text" name="username" class="form-control" required value="<?= htmlspecialchars($editUser['username'] ?? '') ?>"></div>
    <div class="form-group"><label class="form-label">Role</label>
      <select name="role" class="form-control">
        <?php foreach (['admin','pharmacist','manager','viewer'] as $r): ?>
          <option value="<?= $r ?>" <?= ($editUser['role'] ?? 'pharmacist') === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php if (!$editUser): ?>
    <div class="form-group"><label class="form-label">Password</label><input type="password" name="password" class="form-control" placeholder="Default: Pharma@123"></div>
    <?php endif; ?>
    <div style="display:flex;gap:8px">
      <button type="submit" class="btn btn-primary"><?= $editUser ? 'Update' : 'Create User' ?></button>
      <?php if ($editUser): ?><a href="?" class="btn btn-secondary">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>
</div>
<?php require_once __DIR__ . '/../../includes/layout.footer.php'; ?>
