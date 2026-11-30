<?php
$pageTitle = $pageTitle ?? 'Admin';
$cur = basename($_SERVER['SCRIPT_NAME']);
$unread = 0; $pendingPhotos = 0;
if (!empty($_SESSION['admin_id']) && empty($_SESSION['must_change'])) { $unread = (int)db()->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn(); $pendingPhotos = (int)db()->query("SELECT COUNT(*) FROM visitor_photos WHERE status = 'pending'")->fetchColumn(); }
$menu = ['dashboard.php' => 'Dashboard', 'hero.php' => 'Hero / Person Photo', 'slides.php' => 'Slideshow', 'gallery.php' => 'Gallery', 'guest-photos.php' => 'Live Display Photos', 'visitor-photos.php' => 'Visitor Photos', 'users.php' => 'Visitors (Users)', 'sections.php' => 'Sections', 'messages.php' => 'Messages', 'settings.php' => 'Site Settings', 'change-password.php' => 'Account'];
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | Admin</title>
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>">
</head><body>
<?php if (admin_logged_in() && empty($_SESSION['must_change'])): ?>
<aside class="side" id="side">
  <div class="logo">Admin Panel</div>
  <?php foreach ($menu as $f => $label): ?>
    <a href="<?= url('admin/' . $f) ?>" class="<?= $cur === $f ? 'on' : '' ?>"><?= e($label) ?><?php if ($f === 'messages.php' && $unread): ?><span class="badge"><?= $unread ?></span><?php endif; ?><?php if ($f === 'visitor-photos.php' && $pendingPhotos): ?><span class="badge"><?= $pendingPhotos ?></span><?php endif; ?></a>
  <?php endforeach; ?>
  <a href="<?= url('index.php') ?>" target="_blank">View Website &#8599;</a>
  <a href="<?= url('admin/logout.php') ?>" class="out">Logout</a>
</aside>
<?php endif; ?>
<main class="main">
  <div class="topbar"><button id="menuBtn" class="menu-btn">&#9776;</button><h1><?= e($pageTitle) ?></h1>
    <span><?= e($_SESSION['admin_user'] ?? '') ?></span></div>
  <?= flash_render() ?>
