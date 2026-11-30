<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$h = db()->query('SELECT * FROM hero_profile WHERE id = 1')->fetch();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { flash('error', 'Session expired.'); redirect('admin/hero.php'); }
    [$path, $err] = upload_image($_FILES['photo'] ?? [], 'hero');
    if ($err) { flash('error', $err); redirect('admin/hero.php'); }
    $photo = $h['photo'];
    if ($path) { delete_upload($photo); $photo = $path; }
    elseif (!empty($_POST['remove_photo'])) { delete_upload($photo); $photo = null; }
    db()->prepare('UPDATE hero_profile SET person_name=?, designation=?, tagline=?, short_bio=?, photo=?, button_text=?, button_link=? WHERE id=1')
        ->execute([trim($_POST['person_name']) ?: 'Your Name', trim($_POST['designation']), trim($_POST['tagline']), trim($_POST['short_bio']), $photo, trim($_POST['button_text']), trim($_POST['button_link'])]);
    flash('success', 'Hero section updated.'); redirect('admin/hero.php');
}
$pageTitle = 'Hero / Person Photo';
include __DIR__ . '/partials/header.php';
?>
<div class="card"><form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
  <div class="two">
    <div>
      <label>Person name<input name="person_name" value="<?= e($h['person_name']) ?>" required maxlength="120"></label>
      <label>Designation<input name="designation" value="<?= e($h['designation']) ?>" maxlength="150"></label>
      <label>Tagline<input name="tagline" value="<?= e($h['tagline']) ?>" maxlength="255"></label>
      <label>Short bio<textarea name="short_bio" rows="4"><?= e($h['short_bio']) ?></textarea></label>
      <div class="two"><label>Button text<input name="button_text" value="<?= e($h['button_text']) ?>"></label>
      <label>Button link<input name="button_link" value="<?= e($h['button_link']) ?>"></label></div>
    </div>
    <div><label>Person photo (JPG/PNG/WEBP, max <?= MAX_UPLOAD_MB ?> MB, square works best)<input type="file" name="photo" accept="image/*" data-preview="#pv"></label>
      <div class="preview round"><img id="pv" src="<?= e(img_url($h['photo'])) ?>" alt="" <?= $h['photo'] ? '' : 'hidden' ?>></div>
      <?php if ($h['photo']): ?><label class="check"><input type="checkbox" name="remove_photo" value="1"> Remove current photo</label><?php endif; ?></div>
  </div>
  <button class="btn">Save changes</button>
</form></div>
<?php include __DIR__ . '/partials/footer.php'; ?>
