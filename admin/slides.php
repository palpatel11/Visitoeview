<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$editId = (int)($_GET['edit'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { flash('error', 'Session expired.'); redirect('admin/slides.php'); }
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title']); $cap = trim($_POST['caption']); $ord = (int)$_POST['sort_order']; $act = isset($_POST['is_active']) ? 1 : 0;
    [$path, $err] = upload_image($_FILES['image'] ?? [], 'slides');
    if ($err) { flash('error', $err); redirect('admin/slides.php' . ($id ? "?edit=$id" : '')); }
    if ($id) {
        $old = db()->prepare('SELECT image FROM slides WHERE id=?'); $old->execute([$id]); $oldImg = $old->fetchColumn();
        if ($path) delete_upload($oldImg);
        db()->prepare('UPDATE slides SET title=?, caption=?, image=?, sort_order=?, is_active=? WHERE id=?')->execute([$title, $cap, $path ?: $oldImg, $ord, $act, $id]);
        flash('success', 'Slide updated.');
    } else {
        if (!$path) { flash('error', 'Please choose an image.'); redirect('admin/slides.php'); }
        db()->prepare('INSERT INTO slides (title, caption, image, sort_order, is_active) VALUES (?,?,?,?,?)')->execute([$title, $cap, $path, $ord, $act]);
        flash('success', 'Slide added.');
    }
    redirect('admin/slides.php');
}
$edit = null;
if ($editId) { $st = db()->prepare('SELECT * FROM slides WHERE id=?'); $st->execute([$editId]); $edit = $st->fetch(); }
$rows = db()->query('SELECT * FROM slides ORDER BY sort_order, id')->fetchAll();
$pageTitle = 'Slideshow';
include __DIR__ . '/partials/header.php';
?>
<div class="card"><h3><?= $edit ? 'Edit slide' : 'Add new slide' ?></h3>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
  <div class="two">
    <div><label>Title<input name="title" value="<?= e($edit['title'] ?? '') ?>" maxlength="150"></label>
      <label>Caption<input name="caption" value="<?= e($edit['caption'] ?? '') ?>" maxlength="300"></label>
      <div class="two"><label>Order<input type="number" name="sort_order" value="<?= (int)($edit['sort_order'] ?? count($rows) + 1) ?>"></label>
      <label class="check"><input type="checkbox" name="is_active" <?= !$edit || $edit['is_active'] ? 'checked' : '' ?>> Active</label></div></div>
    <div><label>Image <?= $edit ? '(leave empty to keep current)' : '' ?><input type="file" name="image" accept="image/*" data-preview="#pv" <?= $edit ? '' : 'required' ?>></label>
      <div class="preview"><img id="pv" src="<?= e(img_url($edit['image'] ?? '')) ?>" alt="" <?= $edit ? '' : 'hidden' ?>></div></div>
  </div>
  <button class="btn"><?= $edit ? 'Update slide' : 'Add slide' ?></button> <?php if ($edit): ?><a class="btn ghost" href="slides.php">Cancel</a><?php endif; ?>
</form></div>

<div class="card"><h3>All slides (<?= count($rows) ?>)</h3>
<table class="tbl"><tr><th>Photo</th><th>Title / Caption</th><th>Order</th><th>Active</th><th></th></tr>
<?php foreach ($rows as $r): ?>
<tr id="row-<?= $r['id'] ?>"><td><img class="thumb" src="<?= e(img_url($r['image'])) ?>" alt=""></td>
<td><b><?= e($r['title']) ?></b><br><span class="muted"><?= e($r['caption']) ?></span></td><td><?= (int)$r['sort_order'] ?></td>
<td><label class="switch"><input type="checkbox" data-action="toggle_slide" data-id="<?= $r['id'] ?>" <?= $r['is_active'] ? 'checked' : '' ?>><i></i></label></td>
<td class="act"><a href="?edit=<?= $r['id'] ?>">Edit</a> <a href="#" class="del" data-action="delete_slide" data-id="<?= $r['id'] ?>">Delete</a></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="5" class="muted">No slides yet.</td></tr>'; ?></table></div>
<?php include __DIR__ . '/partials/footer.php'; ?>
