<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_user();
$uid = (int)$_SESSION['user_id'];
$max = max(1, (int)setting('visitor_max_photos', '10'));
$auto = setting('visitor_auto_approve', '0') === '1';
$count = fn() => (function () use ($uid) { $s = db()->prepare('SELECT COUNT(*) FROM visitor_photos WHERE user_id = ?'); $s->execute([$uid]); return (int)$s->fetchColumn(); })();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { flash('error', 'Session expired.'); redirect('user/dashboard.php'); }
    $do = $_POST['do'] ?? '';
    if ($do === 'upload') {
        $ok = 0; $title = trim($_POST['title'] ?? ''); $cap = trim($_POST['caption'] ?? '');
        foreach (files_list($_FILES['images'] ?? []) as $f) {
            if ($count() >= $max) { flash('error', "You can upload a maximum of $max photos. Delete one to add more."); break; }
            [$p, $err] = upload_image($f, 'visitors');
            if ($err) { flash('error', $f['name'] . ': ' . $err); continue; }
            if (!$p) continue;
            db()->prepare('INSERT INTO visitor_photos (user_id, title, caption, image, status, reviewed_at) VALUES (?,?,?,?,?,?)')
                ->execute([$uid, mb_substr($title, 0, 150), mb_substr($cap, 0, 300), $p, $auto ? 'approved' : 'pending', $auto ? date('Y-m-d H:i:s') : null]);
            $ok++;
        }
        if ($ok) flash('success', $ok . ' photo(s) uploaded' . ($auto ? ' and published.' : ' - they will appear on the website after admin approval.'));
        elseif (empty($_SESSION['flash'])) flash('error', 'Please choose at least one image.');
    } elseif ($do === 'delete') {
        $st = db()->prepare('SELECT image FROM visitor_photos WHERE id = ? AND user_id = ?'); $st->execute([(int)$_POST['id'], $uid]);
        if ($img = $st->fetchColumn()) {
            delete_upload($img);
            db()->prepare('DELETE FROM visitor_photos WHERE id = ? AND user_id = ?')->execute([(int)$_POST['id'], $uid]);
            flash('success', 'Photo deleted.');
        }
    }
    redirect('user/dashboard.php');
}
$st = db()->prepare('SELECT * FROM visitor_photos WHERE user_id = ? ORDER BY id DESC'); $st->execute([$uid]);
$photos = $st->fetchAll();
$u = current_user();
$pageTitle = 'My Photos';
include __DIR__ . '/partials/header.php';
?>
<div class="welcome"><div class="avatar"><?= $u['avatar'] ? '<img src="' . e(img_url($u['avatar'])) . '" alt="">' : e(mb_strtoupper(mb_substr($u['full_name'], 0, 1))) ?></div>
  <div><h1>Hello, <?= e($u['full_name']) ?></h1><p class="muted"><?= count($photos) ?> of <?= $max ?> photos used</p></div></div>

<div class="panel"><h2>Upload your photo</h2>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="do" value="upload">
  <label>Choose photo(s) - JPG, PNG, WEBP or GIF, max <?= MAX_UPLOAD_MB ?> MB each<input type="file" name="images[]" accept="image/*" multiple required data-preview-multi="#pvs"></label>
  <div class="two"><label>Title (optional)<input name="title" maxlength="150"></label><label>Caption (optional)<input name="caption" maxlength="300"></label></div>
  <div id="pvs" class="pvs"></div>
  <button class="btn">Upload</button>
  <p class="muted small"><?= $auto ? 'Photos are published immediately.' : 'Photos are reviewed by the site owner before they are shown publicly.' ?></p>
</form></div>

<div class="panel"><h2>Your photos</h2>
<?php if (!$photos): ?><p class="muted">You haven't uploaded any photo yet.</p><?php endif; ?>
<div class="mygrid"><?php foreach ($photos as $p): ?>
  <div class="mycard"><img src="<?= e(img_url($p['image'])) ?>" alt="">
    <div class="meta"><b><?= e($p['title'] ?: 'Untitled') ?></b><span class="st st-<?= e($p['status']) ?>"><?= e(ucfirst($p['status'])) ?></span></div>
    <form method="post" onsubmit="return confirm('Delete this photo?')"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="link del">Delete</button></form></div>
<?php endforeach; ?></div></div>
<?php include __DIR__ . '/partials/footer.php'; ?>
