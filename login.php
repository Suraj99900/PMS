<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/PmsSession.php';
require_once __DIR__ . '/classes/PmsAuth.php';

PmsSession::start();
if (PmsSession::isLoggedIn()) {
    header('Location: ' . PMS_URL . 'dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $user = PmsAuth::login($username, $password);
    if ($user) {
        PmsSession::login($user);
        header('Location: ' . PMS_URL . 'dashboard.php');
        exit;
    } else {
        $error = 'Invalid username or password. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login — PharmaFlow</title>
<link rel="stylesheet" href="<?= PMS_ASSET_URL ?>css/pms.css">
<style>
  body { margin:0; }
  .particles { position:fixed; inset:0; pointer-events:none; z-index:0; overflow:hidden; }
  .particle { position:absolute; border-radius:50%; background:rgba(255,255,255,.06); animation:float linear infinite; }
  @keyframes float { 0%{transform:translateY(100vh) scale(0)} 100%{transform:translateY(-100px) scale(1)} }
  .login-body { position:relative; z-index:1; }
</style>
</head>
<body>
<div class="particles" id="particles"></div>
<div class="login-body">
  <div class="login-card fade-in">

    <div class="login-logo">
      <div class="login-logo-icon">
        <svg viewBox="0 0 24 24" fill="#fff"><path d="M19 3H5a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2V5a2 2 0 00-2-2zm-6 14l-4-4 1.41-1.41L13 14.17l4.59-4.58L19 11l-6 6z"/></svg>
      </div>
      <div>
        <h1>PharmaFlow</h1>
        <p>Pharmacist Management System</p>
      </div>
    </div>

    <h2>Welcome back</h2>
    <p class="subtitle">Sign in to your account to continue</p>

    <?php if ($error): ?>
    <div class="alert alert-danger">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="form-group">
        <label class="form-label" for="username">Username or Email</label>
        <div class="input-icon-wrap">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          <input type="text" id="username" name="username" class="form-control" placeholder="Enter username or email"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <div class="input-icon-wrap">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
          <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block" style="margin-top:8px">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
        Sign In
      </button>
    </form>

    <p class="login-footer">
      © <?= date('Y') ?> PharmaFlow &nbsp;·&nbsp;
      <a href="<?= PMS_URL ?>login.php" style="color:var(--primary)">Privacy Policy</a>
    </p>
  </div>
</div>

<script>
// Floating particles
const c = document.getElementById('particles');
for (let i = 0; i < 18; i++) {
  const p = document.createElement('div');
  p.className = 'particle';
  const s = Math.random() * 40 + 10;
  p.style.cssText = `width:${s}px;height:${s}px;left:${Math.random()*100}%;
    animation-duration:${Math.random()*10+8}s;animation-delay:${Math.random()*8}s`;
  c.appendChild(p);
}
</script>
</body>
</html>
