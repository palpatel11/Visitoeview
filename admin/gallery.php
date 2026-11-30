<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { flash('error', 'Session expired.'); redirect('admin/gallery.php'); }
    $do = $_POST['do'] ?? '';
    if ($do === 'add_category') {
        $n = trim($_POST['name'] ?? '');
        if ($n === '') flash('error', 'Category name required.');
        else { try { db()->prepare('INSERT INTO gallery_categories (name, sort_order) VALUES (?, ?)')->execute([mb_substr($n, 0, 80), (int)($_POST['sort_order'] ?? 0)]); flash('success', 'Category added.'); }
               catch (PDOException $e) { flash('error', 'Category already exists.'); } }
    } elseif ($do === 'delete_category') {
        db()->prepare('DELETE FROM gallery_categories WHERE id=?')->execute([(int)$_POST['id']]);
        flash('success', 'Category deleted (its photos are kept as uncategorised).');
    } elseif ($do === 'upload') {
        $cat = (int)($_POST['category_id'] ?? 0) ?: null; $ok = 0; $errs = [];
        foreach (files_list($_FILES['images'] ?? []) as $f) {
            [$p, $err] = upload_image($f, 'gallery');
            if ($err) { $errs[] = $f['name'] . ': ' . $err; continue; }
            if (!$p) continue;
            $title = trim($_POST['title'] ?? '');
            db()->prepare('INSERT INTO gallery_images (category_id, title, image, sort_order) VALUES (?,?,?,?)')->execute([$cat, $title !== '' ? $title : pathinfo($f['name'], PATHINFO_FILENAME), $p, 0]);
            $ok++;
        }
        if ($ok) flash('success', "$ok photo(s) uploaded.");
        foreach ($errs as $e1) flash('error', $e1);
        if (!$ok && !$errs) flash('error', 'Please choose at least one image.');
    } elseif ($do === 'update_image') {
        db()->prepare('UPDATE gallery_images SET title=?, category_id=?, sort_order=? WHERE id=?')
            ->execute([trim($_POST['title']), (int)$_POST['category_id'] ?: null, (int)$_POST['sort_order'], (int)$_POST['id']]);
        flash('success', 'Photo updated.');
    }
    redirect('admin/gallery.php' . (isset($_GET['cat']) ? '?cat=' . (int)$_GET['cat'] : ''));
}
$cats = db()->query('SELECT c.*, (SELECT COUNT(*) FROM gallery_images g WHERE g.category_id=c.id) n FROM gallery_categories c ORDER BY sort_order, name')->fetchAll();
$f = isset($_GET['cat']) ? (int)$_GET['cat'] : null;
if ($f !== null) { $st = db()->prepare('SELECT * FROM gallery_images WHERE category_id <=> ? ORDER BY sort_order, id DESC'); $st->execute([$f ?: null]); }
else $st = db()->query('SELECT * FROM gallery_images ORDER BY sort_order, id DESC');
$imgs = $st->fetchAll();
$pageTitle = 'Gallery';
include __DIR__ . '/partials/header.php';
?>
<div class="two">
<div class="card"><h3>Upload photos</h3>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="do" value="upload">
  <label>Photos (select multiple)<input type="file" name="images[]" accept="image/*" multiple required></label>
  <label>Category<select name="category_id"><option value="0">- None -</option><?php foreach ($cats as $c) echo '<option value="' . $c['id'] . '">' . e($c['name']) . '</option>'; ?></select></label>
  <label>Title (optional - file name used otherwise)<input name="title" maxlength="150"></label>
  <button class="btn">Upload</button></form></div>
<div class="card"><h3>Categories</h3>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="add_category"><input name="name" placeholder="New category" required><button class="btn">Add</button></form>
<ul class="list"><?php foreach ($cats as $c): ?><li><a href="?cat=<?= $c['id'] ?>"><?= e($c['name']) ?></a> <span class="muted">(<?= $c['n'] ?>)</span>
<form method="post" onsubmit="return confirm('Delete this category?')"><?= csrf_field() ?><input type="hidden" name="do" value="delete_category"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="link del">Delete</button></form></li><?php endforeach; ?></ul></div>
</div>

<div class="card"><h3>Photos <?= $f === null ? '(all)' : '(filtered)' ?> <?php if ($f !== null): ?><small class="muted"><a href="gallery.php">show all</a></small><?php endif; ?></h3>
<div class="agrid"><?php foreach ($imgs as $i): ?>
<div class="aitem" id="row-<?= $i['id'] ?>"><img src="<?= e(img_url($i['image'])) ?>" alt="">
  <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="update_image"><input type="hidden" name="id" value="<?= $i['id'] ?>">
    <input name="title" value="<?= e($i['title']) ?>" placeholder="Title">
    <select name="category_id"><option value="0">- None -</option><?php foreach ($cats as $c) echo '<option value="' . $c['id'] . '"' . ($c['id'] == $i['category_id'] ? ' selected' : '') . '>' . e($c['name']) . '</option>'; ?></select>
    <input type="number" name="sort_order" value="<?= (int)$i['sort_order'] ?>" title="Order">
    <div class="aact"><button class="btn sm">Save</button>
    <label class="switch"><input type="checkbox" data-action="toggle_image" data-id="<?= $i['id'] ?>" <?= $i['is_active'] ? 'checked' : '' ?>><i></i></label>
    <a href="#" class="del" data-action="delete_image" data-id="<?= $i['id'] ?>">Delete</a></div></form></div>
<?php endforeach; if (!$imgs) echo '<p class="muted">No photos in this view.</p>'; ?></div></div>
<?php include __DIR__ . '/partials/footer.php'; ?>
