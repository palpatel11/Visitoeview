<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$rows = db()->query('SELECT u.*, (SELECT COUNT(*) FROM visitor_photos p WHERE p.user_id = u.id) photos FROM users u ORDER BY u.id DESC LIMIT 500')->fetchAll();
$pageTitle = 'Visitors (Users)';
include __DIR__ . '/partials/header.php';
?>
<div class="card"><p class="muted">Registered visitors (role: visitor). Disable an account to block login; delete to remove the account and all its photos.</p>
<table class="tbl"><tr><th>Name</th><th>Email</th><th>Photos</th><th>Joined</th><th>Last login</th><th>Active</th><th></th></tr>
<?php foreach ($rows as $u): ?>
<tr id="row-<?= $u['id'] ?>"><td><b><?= e($u['full_name']) ?></b></td><td><?= e($u['email']) ?></td><td><?= (int)$u['photos'] ?></td>
<td><?= e(substr($u['created_at'], 0, 10)) ?></td><td><?= e($u['last_login_at'] ?: '-') ?></td>
<td><label class="switch"><input type="checkbox" data-action="toggle_user" data-id="<?= $u['id'] ?>" <?= $u['is_active'] ? 'checked' : '' ?>><i></i></label></td>
<td><a href="#" class="del" data-action="delete_user" data-id="<?= $u['id'] ?>">Delete</a></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="7" class="muted">No visitors have registered yet.</td></tr>'; ?></table></div>
<?php include __DIR__ . '/partials/footer.php'; ?>
