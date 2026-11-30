<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (admin_logged_in()) redirect('admin/dashboard.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) flash('error', 'Session expired. Try again.');
    elseif (login_locked()) flash('error', 'Too many failed attempts. Try again in 15 minutes.');
    elseif (attempt_login(trim($_POST['username'] ?? ''), $_POST['password'] ?? '')) {
        if ($_SESSION['must_change']) { flash('warning', 'For security, please set a new password before continuing.'); redirect('admin/change-password.php'); }
        redirect('admin/dashboard.php');
    } else flash('error', 'Invalid username or password.');
}
$pageTitle = 'Login';
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Login</title><link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>"></head>
<body class="login-body">
<form method="post" class="login-card" autocomplete="off">
  <h1>Admin Login</h1><p class="muted"><?= e(setting('site_title', APP_NAME)) ?></p>
  <?= flash_render() ?><?= csrf_field() ?>
  <label>Username<input name="username" required autofocus></label>
  <label>Password<input type="password" name="password" required></label>
  <button class="btn" type="submit">Sign in</button>
  <p class="muted small"><a href="<?= url('index.php') ?>">&larr; Back to website</a></p>
</form></body></html>
