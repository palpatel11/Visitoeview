<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_user();
$uid = (int)$_SESSION['user_id'];
$u = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { flash('error', 'Session expired.'); redirect('user/profile.php'); }
    if (($_POST['do'] ?? '') === 'profile') {
        $name = trim($_POST['full_name'] ?? '');
        [$p, $err] = upload_image($_FILES['avatar'] ?? [], 'avatars');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) flash('error', 'Please enter your name (2-100 characters).');
        elseif ($err) flash('error', $err);
        else {
            $av = $u['avatar'];
            if ($p) { delete_upload($av); $av = $p; } elseif (!empty($_POST['remove_avatar'])) { delete_upload($av); $av = null; }
            db()->prepare('UPDATE users SET full_name = ?, avatar = ? WHERE id = ?')->execute([$name, $av, $uid]);
            $_SESSION['user_name'] = $name;
            flash('success', 'Profile updated.');
        }
    } elseif (($_POST['do'] ?? '') === 'password') {
        $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?'); $st->execute([$uid]);
        $new = $_POST['new'] ?? '';
        if (!password_verify($_POST['current'] ?? '', $st->fetchColumn())) flash('error', 'Current password is incorrect.');
        elseif (strlen($new) < 8) flash('error', 'New password must be at least 8 characters.');
        elseif ($new !== ($_POST['confirm'] ?? '')) flash('error', 'New password and confirmation do not match.');
        else { db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]); flash('success', 'Password changed.'); }
    }
    redirect('user/profile.php');
}
$pageTitle = 'Profile';
include __DIR__ . '/partials/header.php';
?>
<div class="panel"><h2>My profile</h2>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="do" value="profile">
  <div class="two"><div><label>Full name<input name="full_name" value="<?= e($u['full_name']) ?>" required maxlength="100"></label>
    <label>Email (cannot be changed)<input value="<?= e($u['email']) ?>" disabled></label></div>
  <div><label>Profile picture<input type="file" name="avatar" accept="image/*" data-preview="#pv"></label>
    <div class="avatar big"><img id="pv" src="<?= e(img_url($u['avatar'])) ?>" alt="" <?= $u['avatar'] ? '' : 'hidden' ?>><?php if (!$u['avatar']) echo '<span>' . e(mb_strtoupper(mb_substr($u['full_name'], 0, 1))) . '</span>'; ?></div>
    <?php if ($u['avatar']): ?><label class="check"><input type="checkbox" name="remove_avatar" value="1"> Remove picture</label><?php endif; ?></div></div>
  <button class="btn">Save profile</button></form></div>
<div class="panel"><h2>Change password</h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="password">
  <div class="two"><label>Current password<input type="password" name="current" required></label><span></span>
  <label>New password<input type="password" name="new" minlength="8" required></label><label>Confirm new password<input type="password" name="confirm" minlength="8" required></label></div>
  <button class="btn">Change password</button></form></div>
<?php include __DIR__ . '/partials/footer.php'; ?>
