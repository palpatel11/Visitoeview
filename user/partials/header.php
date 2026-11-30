<?php
$pageTitle = $pageTitle ?? 'Visitor';
$u = current_user();
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | <?= e(setting('site_title', APP_NAME)) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= url('assets/css/user.css') ?>">
<style>:root{--primary:<?= e(preg_match('/^#[0-9a-f]{6}$/i', setting('primary_color')) ? setting('primary_color') : '#2563eb') ?>}</style>
</head><body class="user-body">
<header class="nav scrolled"><div class="container nav-in">
  <a href="<?= url('index.php') ?>" class="brand"><?= e(setting('site_title', APP_NAME)) ?></a>
  <nav class="u-nav">
    <a href="<?= url('index.php') ?>">Home</a>
    <?php if ($u): ?>
      <a href="<?= url('user/dashboard.php') ?>">My Photos</a>
      <a href="<?= url('user/profile.php') ?>">Profile</a>
      <a href="<?= url('user/logout.php') ?>" class="nav-btn">Logout</a>
    <?php else: ?>
      <a href="<?= url('user/login.php') ?>" class="nav-btn">Login</a>
      <?php if (setting('allow_registration', '1') === '1'): ?><a href="<?= url('user/register.php') ?>" class="nav-btn solid">Register</a><?php endif; ?>
    <?php endif; ?>
  </nav>
</div></header>
<main class="u-main container">
<?= flash_render() ?>
