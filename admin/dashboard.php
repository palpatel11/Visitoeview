<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$q = fn($sql) => (int)db()->query($sql)->fetchColumn();
$stats = [
  'Total visits' => $q('SELECT COUNT(*) FROM visitors'),
  'Visits today' => $q('SELECT COUNT(*) FROM visitors WHERE DATE(visited_at)=CURDATE()'),
  'Active slides' => $q('SELECT COUNT(*) FROM slides WHERE is_active=1'),
  'Gallery photos' => $q('SELECT COUNT(*) FROM gallery_images'),
  'Live display guests' => $q('SELECT COUNT(*) FROM guests'),
  'Live display photos' => $q("SELECT COUNT(*) FROM guest_photos WHERE status='live'"),
  'Registered visitors' => $q('SELECT COUNT(*) FROM users'),
  'Photos awaiting approval' => $q("SELECT COUNT(*) FROM visitor_photos WHERE status='pending'"),
  'Unread messages' => $q('SELECT COUNT(*) FROM contact_messages WHERE is_read=0'),
];
$days = db()->query('SELECT DATE(visited_at) d, COUNT(*) c FROM visitors WHERE visited_at >= CURDATE() - INTERVAL 6 DAY GROUP BY d ORDER BY d')->fetchAll(PDO::FETCH_KEY_PAIR);
$max = max(1, ...array_values($days ?: [1]));
$recent = db()->query('SELECT * FROM contact_messages ORDER BY id DESC LIMIT 5')->fetchAll();
$pageTitle = 'Dashboard';
include __DIR__ . '/partials/header.php';
?>
<div class="stats"><?php foreach ($stats as $k => $v): ?><div class="stat"><b><?= $v ?></b><span><?= e($k) ?></span></div><?php endforeach; ?></div>
<div class="two">
  <div class="card"><h3>Visits - last 7 days</h3>
    <div class="bars"><?php for ($i = 6; $i >= 0; $i--): $d = date('Y-m-d', strtotime("-$i day")); $c = $days[$d] ?? 0; ?>
      <div class="bar"><i style="height:<?= round($c / $max * 100) ?>%"></i><small><?= $c ?></small><em><?= date('D', strtotime($d)) ?></em></div>
    <?php endfor; ?></div></div>
  <div class="card"><h3>Recent messages</h3>
    <?php if (!$recent) echo '<p class="muted">No messages yet.</p>'; foreach ($recent as $m): ?>
      <p class="msg-line"><b><?= e($m['name']) ?></b> <?= $m['is_read'] ? '' : '<span class="badge">new</span>' ?><br><span class="muted"><?= e(mb_strimwidth($m['message'], 0, 90, '...')) ?></span></p>
    <?php endforeach; ?><a href="messages.php">View all &rarr;</a></div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
