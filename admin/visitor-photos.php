<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$status = $_GET['status'] ?? 'pending';
if (!in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) $status = 'pending';
$sql = 'SELECT p.*, u.full_name, u.email FROM visitor_photos p JOIN users u ON u.id = p.user_id' . ($status !== 'all' ? ' WHERE p.status = ?' : '') . ' ORDER BY p.id DESC LIMIT 300';
$st = db()->prepare($sql); $st->execute($status !== 'all' ? [$status] : []);
$rows = $st->fetchAll();
$counts = db()->query('SELECT status, COUNT(*) FROM visitor_photos GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$pageTitle = 'Visitor Photos';
include __DIR__ . '/partials/header.php';
?>
<div class="tabs"><?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $l): ?>
  <a href="?status=<?= $k ?>" class="<?= $status === $k ? 'on' : '' ?>"><?= $l ?><?= $k !== 'all' ? ' (' . (int)($counts[$k] ?? 0) . ')' : '' ?></a><?php endforeach; ?></div>
<div class="card"><div class="agrid">
<?php foreach ($rows as $r): ?>
  <div class="aitem" id="row-<?= $r['id'] ?>"><img src="<?= e(img_url($r['image'])) ?>" alt="">
    <b><?= e($r['title'] ?: 'Untitled') ?></b><div class="muted small"><?= e($r['caption']) ?></div>
    <div class="muted small">by <?= e($r['full_name']) ?> (<?= e($r['email']) ?>)<br><?= e($r['created_at']) ?></div>
    <div class="aact"><span class="pill pill-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span>
      <?php if ($r['status'] !== 'approved'): ?><a href="#" data-action="approve_photo" data-id="<?= $r['id'] ?>">Approve</a><?php endif; ?>
      <?php if ($r['status'] !== 'rejected'): ?><a href="#" class="del" data-action="reject_photo" data-id="<?= $r['id'] ?>">Reject</a><?php endif; ?>
      <a href="#" class="del" data-action="delete_vphoto" data-id="<?= $r['id'] ?>">Delete</a></div></div>
<?php endforeach; if (!$rows) echo '<p class="muted">No photos in this view.</p>'; ?>
</div></div>
<?php include __DIR__ . '/partials/footer.php'; ?>
