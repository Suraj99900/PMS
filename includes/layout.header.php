<?php
// Shared sidebar + topbar partial
// Usage: require PMS_ROOT . 'includes/layout.header.php';
// Expects: $pageTitle (string), $activeNav (string)

if (!defined('PMS_ROOT')) { header('Location: ../login.php'); exit; }
PmsSession::requireLogin();
$user = PmsSession::currentUser();

// Fetch clinic name from settings
$rawSettings = PmsDB::fetchAll("SELECT setting_value FROM pms_settings WHERE setting_key = 'print_header_line1'");
$appHeaderName = (!empty($rawSettings) && !empty($rawSettings[0]['setting_value'])) ? $rawSettings[0]['setting_value'] : PMS_APP_NAME;

function pmsNavItem(string $href, string $title, string $id, string $activeNav, string $icon): string {
    $active = ($activeNav === $id) ? ' active' : '';
    return "<a href=\"{$href}\" class=\"nav-item{$active}\">{$icon}<span>{$title}</span></a>";
}
$iconRx = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= htmlspecialchars(PmsSession::getCsrfToken()) ?>">
<title><?= htmlspecialchars($pageTitle ?? 'PharmaFlow') ?> — <?= htmlspecialchars($appHeaderName) ?></title>
<link rel="stylesheet" href="<?= PMS_ASSET_URL ?>css/pms.css">
</head>
<body class="<?= !empty($hideSidebar) ? 'sidebar-collapsed' : '' ?>">
<div class="pms-layout">

<!-- Sidebar -->
<aside class="pms-sidebar" id="sidebar">
  <div class="sidebar-brand">
    <a href="<?= PMS_URL ?>dashboard.php" class="sidebar-logo">
      <div class="sidebar-logo-icon">
        <svg viewBox="0 0 24 24" fill="#fff"><path d="M19 3H5a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2V5a2 2 0 00-2-2zm-7 14l-5-5 1.41-1.41L12 14.17l7.59-7.59L21 8l-9 9z"/></svg>
      </div>
      <div class="sidebar-logo-text">
        <h1 style="font-size:1.1rem; line-height:1.2; white-space:normal; margin-bottom:2px;"><?= htmlspecialchars($appHeaderName) ?></h1>
        <span>Pharmacy Management</span>
      </div>
    </a>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <?= pmsNavItem(PMS_URL.'dashboard.php', 'Dashboard', 'dashboard', $activeNav ?? '', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>') ?>

    <div class="nav-section-label">Pharmacy</div>
    <?= pmsNavItem(PMS_URL.'modules/dispense/index.php', 'Drug Dispense', 'dispense', $activeNav ?? '', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 3H5a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2V5a2 2 0 00-2-2z"/><path d="M12 8v8M8 12h8"/></svg>') ?>
    <?= pmsNavItem(PMS_URL.'modules/inventory/index.php', 'Inventory Overview', 'inventory', $activeNav ?? '', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 7H4a2 2 0 00-2 2v10a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2z"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg>') ?>
    <?= pmsNavItem(PMS_URL.'modules/inventory/bulk_upload.php', 'Bulk Upload', 'bulk_upload', $activeNav ?? '', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>') ?>
    <?= pmsNavItem(PMS_URL.'modules/inventory/purchase_log.php', 'Purchased Items', 'purchases', $activeNav ?? '', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>') ?>
    <?= pmsNavItem(PMS_URL.'modules/reports/index.php', 'Dispense Reports', 'reports', $activeNav ?? '', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>') ?>
    <?= pmsNavItem(PMS_URL.'modules/reports/mis.php', 'MIS Analytics', 'mis', $activeNav ?? '', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>') ?>

    <div class="nav-section-label">Administration</div>
    <?= pmsNavItem(PMS_URL.'modules/management/drugs.php', 'Drug Management', 'drugs', $activeNav ?? '', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>') ?>
    <?= pmsNavItem(PMS_URL.'modules/management/patients.php', 'Patients', 'patients', $activeNav ?? '', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>') ?>
    <?= pmsNavItem(PMS_URL.'modules/management/doctors.php', 'Doctors', 'doctors', $activeNav ?? '', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 16v2a2 2 0 002 2h2"/><path d="M19 8v4"/></svg>') ?>
    <?= pmsNavItem(PMS_URL.'modules/management/vendors.php', 'Vendors', 'vendors', $activeNav ?? '', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>') ?>
    <?= pmsNavItem(PMS_URL.'modules/management/users.php', 'Users', 'users', $activeNav ?? '', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>') ?>
    <?= pmsNavItem(PMS_URL.'modules/management/settings.php', 'Print Settings', 'settings', $activeNav ?? '', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>') ?>

    <div class="nav-section-label">Help</div>
    <?= pmsNavItem(PMS_URL.'modules/docs/index.php', 'Documentation', 'docs', $activeNav ?? '', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>') ?>
  </nav>

  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
      <div class="sidebar-user-info">
        <div class="name"><?= htmlspecialchars($user['name']) ?></div>
        <div class="role"><?= ucfirst($user['role']) ?></div>
      </div>
      <a href="<?= PMS_URL ?>logout.php" class="topbar-btn" title="Logout">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      </a>
    </div>
  </div>
</aside>

<!-- Main -->
<main class="pms-main">
<header class="pms-topbar">
  <button class="topbar-btn" id="sidebarToggle">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
  </button>
  <div class="topbar-title"><?= htmlspecialchars($pageTitle ?? '') ?></div>
  <div class="topbar-actions">
    <span style="font-size:.8rem;color:var(--text-muted)"><?= date('d M Y') ?></span>
  </div>
</header>
<div class="pms-content fade-in">
