<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Count one visit per browser session
if (empty($_SESSION['counted'])) {
    db()->prepare('INSERT INTO visitors (ip_address, user_agent) VALUES (?, ?)')
        ->execute([client_ip(), substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)]);
    $_SESSION['counted'] = 1;
}

$hero = db()->query('SELECT * FROM hero_profile WHERE id = 1')->fetch() ?: ['person_name' => 'Your Name'];
$sections = [];
foreach (db()->query('SELECT * FROM sections ORDER BY sort_order, id') as $s) $sections[$s['section_key']] = $s;
$cats = db()->query('SELECT id, name FROM gallery_categories ORDER BY sort_order, name')->fetchAll();
$images = db()->query('SELECT g.*, c.name AS cat FROM gallery_images g LEFT JOIN gallery_categories c ON c.id = g.category_id WHERE g.is_active = 1 ORDER BY g.sort_order, g.id DESC')->fetchAll();
$vphotos = db()->query("SELECT p.*, u.full_name, u.avatar FROM visitor_photos p JOIN users u ON u.id = p.user_id WHERE p.status = 'approved' AND u.is_active = 1 ORDER BY p.id DESC LIMIT 60")->fetchAll();
$allowReg = setting('allow_registration', '1') === '1';
$slideCount = (int)db()->query('SELECT COUNT(*) FROM slides WHERE is_active = 1')->fetchColumn();
$visible = fn($k) => !empty($sections[$k]) && $sections[$k]['is_visible'];
$title = setting('site_title', APP_NAME);
$initial = mb_strtoupper(mb_substr($hero['person_name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> - <?= e($hero['person_name']) ?></title>
<meta name="description" content="<?= e(setting('meta_description')) ?>">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<style>:root{--primary:<?= e(preg_match('/^#[0-9a-f]{6}$/i', setting('primary_color')) ? setting('primary_color') : '#2563eb') ?>}</style>
</head>
<body>
<header class="nav" id="nav">
  <div class="container nav-in">
    <a href="#top" class="brand"><?= e($title) ?></a>
    <button class="nav-toggle" id="navToggle" aria-label="Menu">&#9776;</button>
    <nav id="navLinks">
      <?php if ($visible('slideshow') && $slideCount): ?><a href="#slideshow">Slideshow</a><?php endif; ?>
      <?php if ($visible('about')): ?><a href="#about">About</a><?php endif; ?>
      <?php if ($visible('gallery')): ?><a href="#gallery">Gallery</a><?php endif; ?>
      <?php if ($visible('visitor_photos')): ?><a href="#visitors">Visitors</a><?php endif; ?>
      <?php if ($visible('contact')): ?><a href="#contact">Contact</a><?php endif; ?>
      <a href="<?= url('share.php') ?>">Share a photo</a><a href="<?= url('display.php') ?>" target="_blank">Live screen</a>
      <?php if (user_logged_in()): ?>
        <a href="<?= url('user/dashboard.php') ?>" class="nav-btn">My Photos</a>
        <a href="<?= url('user/logout.php') ?>" class="nav-btn solid">Logout</a>
      <?php else: ?>
        <a href="<?= url('user/login.php') ?>" class="nav-btn">Login</a>
        <?php if ($allowReg): ?><a href="<?= url('user/register.php') ?>" class="nav-btn solid">Register</a><?php endif; ?>
      <?php endif; ?>
    </nav>
  </div>
</header>

<!-- HERO : person's photo at top -->
<section class="hero" id="top">
  <div class="container hero-in">
    <div class="hero-photo reveal">
      <?php if (!empty($hero['photo'])): ?>
        <img src="<?= e(img_url($hero['photo'])) ?>" alt="<?= e($hero['person_name']) ?>">
      <?php else: ?><span class="initial"><?= e($initial) ?></span><?php endif; ?>
    </div>
    <div class="hero-text reveal">
      <p class="eyebrow"><?= e($hero['designation'] ?? '') ?></p>
      <h1><?= e($hero['person_name']) ?></h1>
      <p class="tagline"><?= e($hero['tagline'] ?? '') ?></p>
      <p class="bio"><?= nl2br(e($hero['short_bio'] ?? '')) ?></p>
      <?php if (!empty($hero['button_text'])): ?>
        <a class="btn" href="<?= e($hero['button_link'] ?: '#gallery') ?>"><?= e($hero['button_text']) ?></a>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ($visible('slideshow') && $slideCount): $s = $sections['slideshow']; ?>
<section class="section alt" id="slideshow">
  <div class="container">
    <div class="sec-head reveal"><h2><?= e($s['title']) ?></h2><p><?= e($s['subtitle']) ?></p></div>
    <div class="slider reveal" id="slider" aria-live="polite">
      <div class="slides" id="slides"><div class="loading">Loading photos&hellip;</div></div>
      <button class="s-btn prev" id="prev" aria-label="Previous">&#10094;</button>
      <button class="s-btn next" id="next" aria-label="Next">&#10095;</button>
      <div class="dots" id="dots"></div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($visible('about')): $s = $sections['about']; ?>
<section class="section" id="about">
  <div class="container about <?= $s['image'] ? 'has-img' : '' ?>">
    <?php if ($s['image']): ?><div class="about-img reveal"><img src="<?= e(img_url($s['image'])) ?>" alt="<?= e($s['title']) ?>"></div><?php endif; ?>
    <div class="reveal">
      <div class="sec-head left"><h2><?= e($s['title']) ?></h2><p><?= e($s['subtitle']) ?></p></div>
      <p class="about-text"><?= nl2br(e($s['content'])) ?></p>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($visible('gallery')): $s = $sections['gallery']; ?>
<section class="section alt" id="gallery">
  <div class="container">
    <div class="sec-head reveal"><h2><?= e($s['title']) ?></h2><p><?= e($s['subtitle']) ?></p></div>
    <?php if ($images): ?>
    <div class="filters reveal" id="filters">
      <button class="chip active" data-cat="all">All</button>
      <?php foreach ($cats as $c): ?><button class="chip" data-cat="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></button><?php endforeach; ?>
    </div>
    <div class="grid" id="grid">
      <?php foreach ($images as $im): ?>
        <figure class="g-item reveal" data-cat="<?= (int)$im['category_id'] ?>">
          <img loading="lazy" src="<?= e(img_url($im['image'])) ?>" alt="<?= e($im['title'] ?: 'Gallery photo') ?>" data-full="<?= e(img_url($im['image'])) ?>" data-title="<?= e($im['title']) ?>">
          <?php if ($im['title']): ?><figcaption><?= e($im['title']) ?></figcaption><?php endif; ?>
        </figure>
      <?php endforeach; ?>
    </div>
    <?php else: ?><p class="empty">Photos will appear here soon.</p><?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($visible('visitor_photos')): $s = $sections['visitor_photos']; ?>
<section class="section" id="visitors">
  <div class="container">
    <div class="sec-head reveal"><h2><?= e($s['title']) ?></h2><p><?= e($s['subtitle']) ?></p></div>
    <?php if ($s['content']): ?><p class="v-lead reveal"><?= nl2br(e($s['content'])) ?></p><?php endif; ?>
    <div class="v-cta reveal">
      <?php if (user_logged_in()): ?><a class="btn" href="<?= url('user/dashboard.php') ?>">Upload your photo</a>
      <?php elseif ($allowReg): ?><a class="btn" href="<?= url('user/register.php') ?>">Register &amp; add your photo</a> <a class="btn ghost" href="<?= url('user/login.php') ?>">Login</a>
      <?php else: ?><a class="btn" href="<?= url('user/login.php') ?>">Login</a><?php endif; ?>
    </div>
    <?php if ($vphotos): ?>
    <div class="grid">
      <?php foreach ($vphotos as $v): ?>
        <figure class="g-item vcard reveal">
          <img loading="lazy" src="<?= e(img_url($v['image'])) ?>" alt="<?= e($v['title'] ?: 'Photo by ' . $v['full_name']) ?>" data-full="<?= e(img_url($v['image'])) ?>" data-title="<?= e(trim(($v['title'] ? $v['title'] . ' - ' : '') . $v['full_name'])) ?>">
          <div class="by"><span class="av"><?php if ($v['avatar']): ?><img src="<?= e(img_url($v['avatar'])) ?>" alt=""><?php else: echo e(mb_strtoupper(mb_substr($v['full_name'], 0, 1))); endif; ?></span>
            <span><b><?= e($v['full_name']) ?></b><?php if ($v['caption']): ?><br><small><?= e($v['caption']) ?></small><?php endif; ?></span></div>
        </figure>
      <?php endforeach; ?>
    </div>
    <?php else: ?><p class="empty">Be the first visitor to share a photo!</p><?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($visible('contact')): $s = $sections['contact']; ?>
<section class="section alt" id="contact">
  <div class="container">
    <div class="sec-head reveal"><h2><?= e($s['title']) ?></h2><p><?= e($s['subtitle']) ?></p></div>
    <div class="contact reveal">
      <div class="contact-info">
        <p><?= nl2br(e($s['content'])) ?></p>
        <?php if (setting('contact_email')): ?><p><strong>Email</strong><br><a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a></p><?php endif; ?>
        <?php if (setting('contact_phone')): ?><p><strong>Phone</strong><br><?= e(setting('contact_phone')) ?></p><?php endif; ?>
        <?php if (setting('contact_address')): ?><p><strong>Address</strong><br><?= e(setting('contact_address')) ?></p><?php endif; ?>
      </div>
      <form id="contactForm" class="card-form" novalidate>
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off">
        <div class="row"><input name="name" placeholder="Your name" required maxlength="100"><input type="email" name="email" placeholder="Email address" required maxlength="150"></div>
        <input name="subject" placeholder="Subject (optional)" maxlength="150">
        <textarea name="message" rows="5" placeholder="Your message" required maxlength="3000"></textarea>
        <button class="btn" type="submit">Send Message</button>
        <p class="form-msg" id="formMsg"></p>
      </form>
    </div>
  </div>
</section>
<?php endif; ?>

<footer class="footer">
  <div class="container">
    <div class="social">
      <?php foreach (['facebook_url' => 'Facebook', 'instagram_url' => 'Instagram', 'twitter_url' => 'Twitter', 'linkedin_url' => 'LinkedIn'] as $k => $label)
        if (setting($k)): ?><a href="<?= e(setting($k)) ?>" target="_blank" rel="noopener"><?= $label ?></a><?php endif; ?>
    </div>
    <p>&copy; <?= date('Y') ?> <?= e($title) ?>. <?= e(setting('footer_text')) ?></p>
  </div>
</footer>

<div class="lightbox" id="lightbox"><button class="lb-close" id="lbClose" aria-label="Close">&times;</button><img id="lbImg" alt=""><p id="lbCap"></p></div>
<script>window.APP={api:"<?= url('api') ?>"};</script>
<script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>
