<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$guests = db()->query("SELECT g.*, (SELECT COUNT(*) FROM guest_photos p WHERE p.guest_id = g.id) n FROM guests g ORDER BY g.last_seen_at DESC LIMIT 100")->fetchAll();
$byGuest = [];
foreach (db()->query('SELECT * FROM guest_photos ORDER BY id DESC LIMIT 600') as $p) $byGuest[$p['guest_id']][] = $p;
$pageTitle = 'Live Display Photos';
include __DIR__ . '/partials/header.php';
?>
<div class="card"><p class="muted">Photos shared through <a href="<?= url('share.php') ?>" target="_blank">share.php</a> play on <a href="<?= url('display.php') ?>" target="_blank">display.php</a>.
They are published immediately; use <b>Hide</b> to stop a photo playing (file kept) or <b>Delete</b> to remove it permanently. Deleting a guest removes their name and all photos.</p></div>
<?php foreach ($guests as $g): ?>
<div class="card" id="row-g<?= $g['id'] ?>">
  <h3><?= e($g['display_name']) ?> <span class="muted small">- <?= (int)$g['n'] ?> photo(s), <?= (int)$g['visit_count'] ?> visit(s), last seen <?= e($g['last_seen_at']) ?>, consent <?= e(substr($g['consent_at'], 0, 10)) ?></span>
    <a href="#" class="del small" data-action="delete_guest" data-id="<?= $g['id'] ?>" data-row="row-g<?= $g['id'] ?>">Delete guest + all photos</a></h3>
  <div class="agrid"><?php foreach ($byGuest[$g['id']] ?? [] as $p): ?>
    <div class="aitem" id="row-p<?= $p['id'] ?>"><img src="<?= e(img_url($p['image'])) ?>" alt="" <?= $p['status'] === 'removed' ? 'style="opacity:.35"' : '' ?>>
      <div class="muted small"><?= e($p['created_at']) ?> - <?= round($p['size_bytes'] / 1024) ?> KB - <span class="pill pill-<?= $p['status'] === 'live' ? 'approved' : 'rejected' ?>"><?= e($p['status']) ?></span></div>
      <div class="aact"><?php if ($p['status'] === 'live'): ?><a href="#" data-action="hide_guest_photo" data-id="<?= $p['id'] ?>" data-row="row-p<?= $p['id'] ?>">Hide</a><?php else: ?><a href="#" data-action="show_guest_photo" data-id="<?= $p['id'] ?>" data-row="row-p<?= $p['id'] ?>">Show</a><?php endif; ?>
      <a href="#" class="del" data-action="delete_guest_photo" data-id="<?= $p['id'] ?>" data-row="row-p<?= $p['id'] ?>">Delete</a></div></div>
  <?php endforeach; ?></div>
</div>
<?php endforeach; if (!$guests) echo '<div class="card"><p class="muted">Nobody has shared a photo yet.</p></div>'; ?>
<?php include __DIR__ . '/partials/footer.php'; ?>
