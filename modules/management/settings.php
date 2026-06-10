<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';

$pageTitle = 'Print Header Settings'; 
$activeNav = 'settings';
$msg = '';

PmsSession::requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $line1 = PmsDB::escape(trim($_POST['print_header_line1'] ?? ''));
    $line2 = PmsDB::escape(trim($_POST['print_header_line2'] ?? ''));
    $line3 = PmsDB::escape(trim($_POST['print_header_line3'] ?? ''));
    $line4 = PmsDB::escape(trim($_POST['print_header_line4'] ?? ''));

    $configs = [
        'print_header_line1' => $line1,
        'print_header_line2' => $line2,
        'print_header_line3' => $line3,
        'print_header_line4' => $line4,
    ];

    foreach ($configs as $k => $v) {
        PmsDB::query("INSERT INTO pms_settings (setting_key, setting_value) VALUES ('{$k}', '{$v}') ON DUPLICATE KEY UPDATE setting_value='{$v}'");
    }
    $msg = 'Print header settings updated successfully.';
}

$rawSettings = PmsDB::fetchAll("SELECT * FROM pms_settings");
$settings = [];
foreach ($rawSettings as $s) {
    $settings[$s['setting_key']] = $s['setting_value'];
}

require_once __DIR__ . '/../../includes/layout.header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-success">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
    <?= $msg ?>
</div>
<?php endif; ?>

<div class="card" style="max-width: 600px; margin: 0 auto;">
  <div class="card-title" style="margin-bottom:18px">Print Header Configuration</div>
  <p style="color:var(--text-muted);font-size:0.9rem;margin-bottom:20px;">
    These settings control the text displayed at the top of A4 PDF documents like Purchase Vouchers and Dispense Bills.
  </p>
  
  <form method="POST">
    <div class="form-group">
        <label class="form-label">Header Line 1 (Pharmacy Name / Title)</label>
        <input type="text" name="print_header_line1" class="form-control" style="font-weight:bold;color:var(--primary)" value="<?= htmlspecialchars($settings['print_header_line1'] ?? '') ?>" placeholder="e.g. Jeevan medical">
    </div>
    
    <div class="form-group">
        <label class="form-label">Header Line 2 (Address Part 1)</label>
        <input type="text" name="print_header_line2" class="form-control" value="<?= htmlspecialchars($settings['print_header_line2'] ?? '') ?>" placeholder="e.g. Shop no 4 jijau market sus pashan road sus,">
    </div>
    
    <div class="form-group">
        <label class="form-label">Header Line 3 (Address Part 2)</label>
        <input type="text" name="print_header_line3" class="form-control" value="<?= htmlspecialchars($settings['print_header_line3'] ?? '') ?>" placeholder="e.g. goan, opposite Bus stop, Pune, Maharashtra 411021">
    </div>
    
    <div class="form-group">
        <label class="form-label">Header Line 4 (Phone & Details)</label>
        <input type="text" name="print_header_line4" class="form-control" value="<?= htmlspecialchars($settings['print_header_line4'] ?? '') ?>" placeholder="e.g. Phone: 098505 55063">
    </div>
    
    <div style="margin-top:24px">
      <button type="submit" class="btn btn-primary">Save Settings</button>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../includes/layout.footer.php'; ?>
