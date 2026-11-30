<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (user_logged_in()) redirect('user/dashboard.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) flash('error', 'Session expired. Please try again.');
    else {
        $err = attempt_user_login(strtolower(trim($_POST['email'] ?? '')), $_POST['password'] ?? '');
        if (!$err) redirect('user/dashboard.php');
        flash('error', $err);
    }
}
$pageTitle = 'Login';
include __DIR__ . '/partials/header.php';
?>
<div class="auth-card">
  <h1>Visitor login</h1><p class="muted">Login to upload and manage your photos.</p>
  <form method="post"><?= csrf_field() ?>
    <label>Email<input type="email" name="email" required autofocus></label>
    <label>Password<input type="password" name="password" required></label>
    <button class="btn" type="submit">Login</button>
  </form>
  <?php if (setting('allow_registration', '1') === '1'): ?><p class="muted center">New here? <a href="register.php">Create an account</a></p><?php endif; ?>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
