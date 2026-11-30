<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin(true); // allowed even when a change is forced
$forced = !empty($_SESSION['must_change']);
$id = (int)$_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { flash('error', 'Session expired.'); redirect('admin/change-password.php'); }
    $cur = $_POST['current'] ?? ''; $new = $_POST['new'] ?? ''; $conf = $_POST['confirm'] ?? '';
    $user = trim($_POST['username'] ?? $_SESSION['admin_user']);
    $st = db()->prepare('SELECT password_hash FROM admins WHERE id = ?'); $st->execute([$id]);
    $hash = $st->fetchColumn();
    $dup = db()->prepare('SELECT COUNT(*) FROM admins WHERE username = ? AND id <> ?'); $dup->execute([$user, $id]);
    if (!password_verify($cur, $hash)) flash('error', 'Current password is incorrect.');
    elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $user)) flash('error', 'Username must be 3-50 characters (letters, numbers, _ . -).');
    elseif ($dup->fetchColumn()) flash('error', 'That username is already taken.');
    elseif (strlen($new) < 8) flash('error', 'New password must be at least 8 characters.');
    elseif ($new === DEFAULT_ADMIN_PASSWORD || $new === $cur) flash('error', 'Choose a password different from the current/default one.');
    elseif ($new !== $conf) flash('error', 'New password and confirmation do not match.');
    else {
        db()->prepare('UPDATE admins SET username = ?, password_hash = ?, must_change_password = 0 WHERE id = ?')
            ->execute([$user, password_hash($new, PASSWORD_DEFAULT), $id]);
        session_regenerate_id(true);
        $_SESSION['must_change'] = false; $_SESSION['admin_user'] = $user;
        flash('success', 'Credentials updated successfully.');
        redirect('admin/dashboard.php');
    }
    redirect('admin/change-password.php');
}
$pageTitle = $forced ? 'Set a New Password' : 'Account';
include __DIR__ . '/partials/header.php';
?>
<div class="card narrow">
  <?php if ($forced): ?><div class="alert alert-warning">You are using the default password. You must change it to continue.</div><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <label>Username<input name="username" value="<?= e($_SESSION['admin_user']) ?>" required></label>
    <label>Current password<input type="password" name="current" required></label>
    <label>New password (min 8 characters)<input type="password" name="new" minlength="8" required></label>
    <label>Confirm new password<input type="password" name="confirm" minlength="8" required></label>
    <button class="btn" type="submit">Update</button>
    <?php if ($forced): ?><a class="btn ghost" href="<?= url('admin/logout.php') ?>">Logout</a><?php endif; ?>
  </form>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
