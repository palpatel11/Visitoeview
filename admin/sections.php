<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { flash('error', 'Session expired.'); redirect('admin/sections.php'); }
    $key = $_POST['section_key'] ?? '';
    $st = db()->prepare('SELECT * FROM sections WHERE section_key=?'); $st->execute([$key]); $s = $st->fetch();
    if ($s) {
        $img = $s['image'];
        if ($key === 'about') {
            [$p, $err] = upload_image($_FILES['image'] ?? [], 'about');
            if ($err) { flash('error', $err); redirect('admin/sections.php'); }
            if ($p) { delete_upload($img); $img = $p; } elseif (!empty($_POST['remove_image'])) { delete_upload($img); $img = null; }
        }
        db()->prepare('UPDATE sections SET title=?, subtitle=?, content=?, image=?, is_visible=?, sort_order=? WHERE section_key=?')
            ->execute([trim($_POST['title']), trim($_POST['subtitle']), trim($_POST['content'] ?? ''), $img, isset($_POST['is_visible']) ? 1 : 0, (int)$_POST['sort_order'], $key]);
        flash('success', ucfirst($key) . ' section saved.');
    }
    redirect('admin/sections.php#' . $key);
}
$rows = db()->query('SELECT * FROM sections ORDER BY sort_order, id')->fetchAll();
$hasText = ['about' => true, 'contact' => true, 'visitor_photos' => true];
$pageTitle = 'Sections';
include __DIR__ . '/partials/header.php';
?>
<p class="muted">Edit the heading, text and visibility of each website section. Slides and gallery photos are managed in their own pages.</p>
<?php foreach ($rows as $s): $k = $s['section_key']; ?>
<div class="card" id="<?= e($k) ?>"><h3><?= e(ucfirst($k)) ?> section</h3>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="section_key" value="<?= e($k) ?>">
  <div class="two"><label>Title<input name="title" value="<?= e($s['title']) ?>" required maxlength="150"></label>
  <label>Subtitle<input name="subtitle" value="<?= e($s['subtitle']) ?>" maxlength="255"></label></div>
  <?php if (isset($hasText[$k])): ?><label>Content<textarea name="content" rows="6"><?= e($s['content']) ?></textarea></label><?php else: ?><input type="hidden" name="content" value="<?= e($s['content']) ?>"><?php endif; ?>
  <?php if ($k === 'about'): ?><label>Section image (optional)<input type="file" name="image" accept="image/*" data-preview="#pv-about"></label>
    <div class="preview"><img id="pv-about" src="<?= e(img_url($s['image'])) ?>" alt="" <?= $s['image'] ? '' : 'hidden' ?>></div>
    <?php if ($s['image']): ?><label class="check"><input type="checkbox" name="remove_image" value="1"> Remove image</label><?php endif; ?><?php endif; ?>
  <div class="two"><label>Display order<input type="number" name="sort_order" value="<?= (int)$s['sort_order'] ?>"></label>
  <label class="check"><input type="checkbox" name="is_visible" <?= $s['is_visible'] ? 'checked' : '' ?>> Show on website</label></div>
  <button class="btn">Save <?= e($k) ?></button></form></div>
<?php endforeach; ?>
<?php include __DIR__ . '/partials/footer.php'; ?>
