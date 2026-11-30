<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (user_logged_in()) redirect('user/dashboard.php');
if (setting('allow_registration', '1') !== '1') { flash('error', 'Registration is currently closed.'); redirect('index.php'); }
$old = ['full_name' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = ['full_name' => trim($_POST['full_name'] ?? ''), 'email' => strtolower(trim($_POST['email'] ?? ''))];
    $pw = $_POST['password'] ?? ''; $cf = $_POST['confirm'] ?? '';
    $exists = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ?'); $exists->execute([$old['email']]);
    if (!csrf_verify()) flash('error', 'Session expired. Please try again.');
    elseif (!empty($_POST['website'])) redirect('index.php'); // honeypot
    elseif (mb_strlen($old['full_name']) < 2 || mb_strlen($old['full_name']) > 100) flash('error', 'Please enter your name (2-100 characters).');
    elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) flash('error', 'Please enter a valid email address.');
    elseif ($exists->fetchColumn()) flash('error', 'An account with this email already exists. Please login.');
    elseif (strlen($pw) < 8) flash('error', 'Password must be at least 8 characters.');
    elseif ($pw !== $cf) flash('error', 'Password and confirmation do not match.');
    else {
        db()->prepare('INSERT INTO users (full_name, email, password_hash) VALUES (?,?,?)')
            ->execute([$old['full_name'], $old['email'], password_hash($pw, PASSWORD_DEFAULT)]);
        $id = (int)db()->lastInsertId();
        user_start_session(['id' => $id, 'full_name' => $old['full_name']]);
        flash('success', 'Welcome! Your account is ready - upload your first photo below.');
        redirect('user/dashboard.php');
    }
}
$pageTitle = 'Register';
include __DIR__ . '/partials/header.php';
?>
<div class="auth-card">
  <h1>Create your account</h1><p class="muted">Join as a visitor and share your photo on the website.</p>
  <form method="post" autocomplete="off"><?= csrf_field() ?>
    <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off">
    <label>Full name<input name="full_name" value="<?= e($old['full_name']) ?>" required maxlength="100"></label>
    <label>Email<input type="email" name="email" value="<?= e($old['email']) ?>" required maxlength="150"></label>
    <label>Password (min 8 characters)<input type="password" name="password" minlength="8" required></label>
    <label>Confirm password<input type="password" name="confirm" minlength="8" required></label>
    <button class="btn" type="submit">Register</button>
  </form>
  <p class="muted center">Already registered? <a href="login.php">Login</a></p>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
