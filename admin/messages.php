<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$rows = db()->query('SELECT * FROM contact_messages ORDER BY id DESC LIMIT 200')->fetchAll();
$pageTitle = 'Messages';
include __DIR__ . '/partials/header.php';
?>
<div class="card"><?php if (!$rows) echo '<p class="muted">No messages yet.</p>'; foreach ($rows as $m): ?>
<div class="msg <?= $m['is_read'] ? '' : 'unread' ?>" id="row-<?= $m['id'] ?>">
  <div class="msg-h"><b><?= e($m['name']) ?></b> &lt;<a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>&gt; <span class="muted"><?= e($m['created_at']) ?></span></div>
  <?php if ($m['subject']): ?><div><b>Subject:</b> <?= e($m['subject']) ?></div><?php endif; ?>
  <p><?= nl2br(e($m['message'])) ?></p>
  <a href="#" data-action="read_message" data-id="<?= $m['id'] ?>"><?= $m['is_read'] ? '' : 'Mark as read' ?></a>
  <a href="#" class="del" data-action="delete_message" data-id="<?= $m['id'] ?>">Delete</a></div>
<?php endforeach; ?></div>
<?php include __DIR__ . '/partials/footer.php'; ?>
