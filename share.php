<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/guest.php';
$guest = current_guest();
$needConsent = !$guest || $guest['consent_version'] !== consent_version();
$photos = $guest ? guest_live_photos((int)$guest['id']) : [];
$title = setting('site_title', APP_NAME);
$secs = (int)setting('display_seconds', '8');
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Share your photo - <?= e($title) ?></title>
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= url('assets/css/share.css') ?>">
<style>:root{--primary:<?= e(preg_match('/^#[0-9a-f]{6}$/i', setting('primary_color')) ? setting('primary_color') : '#2563eb') ?>}</style>
</head><body class="share-body">
<header class="nav scrolled"><div class="container nav-in">
  <a href="<?= url('index.php') ?>" class="brand"><?= e($title) ?></a>
  <nav class="u-nav"><a href="<?= url('index.php') ?>">Home</a><a href="<?= url('display.php') ?>" target="_blank">Open display screen</a></nav>
</div></header>

<main class="share-main">
<div class="card">
  <?php if ($guest): ?>
    <div id="welcome" class="welcome-back">
      <h1>Welcome back, <?= e($guest['display_name']) ?>!</h1>
      <p>This is visit #<?= (int)$guest['visit_count'] ?>. Your earlier photos will play again after your new one.
         <a href="#" id="notMe">Not you?</a></p>
    </div>
  <?php else: ?>
    <h1>Put your photo on the big screen</h1>
    <p class="muted">Tell us your name, pick your photo(s) - they start playing on the display within seconds, for <?= $secs ?> seconds each.</p>
  <?php endif; ?>

  <form id="shareForm" enctype="multipart/form-data" novalidate>
    <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off">
    <label>Your name
      <input name="name" id="name" maxlength="60" required autocomplete="name" placeholder="e.g. Asha Rao" value="<?= e($guest['display_name'] ?? '') ?>">
    </label>
    <label>Your photo(s) <span class="muted">- JPG, PNG, WEBP or GIF, up to <?= rtrim(rtrim(number_format(MAX_UPLOAD_MB, 1), '0'), '.') ?> MB each, max <?= MAX_FILES_PER_UPLOAD ?> at a time</span>
      <input type="file" name="photos[]" id="photos" accept="image/*" multiple required>
    </label>
    <div id="previews" class="previews"></div>

    <?php if ($needConsent): ?>
    <div class="consent">
      <label class="check"><input type="checkbox" name="consent" id="consent" value="1" required>
        <span><?= e(consent_text()) ?></span></label>
    </div>
    <?php else: ?>
    <p class="muted small">You agreed to the display rules on <?= e(substr($guest['consent_at'], 0, 10)) ?>.
      <a href="#" id="showConsent">Read them again</a></p>
    <p id="consentText" class="small" hidden><?= e(consent_text()) ?></p>
    <input type="hidden" name="consent" value="1">
    <?php endif; ?>

    <button class="btn" id="sendBtn" type="submit">Send to the screen</button>
    <div class="progress" id="progress" hidden><i id="bar"></i></div>
    <p id="msg" class="form-msg" role="status"></p>
  </form>

  <div id="done" class="done" hidden>
    <h2>&#127881; You're on the screen!</h2>
    <p id="doneText"></p>
    <div id="codeBox" class="codebox" hidden>
      <p><b>Save this recovery code.</b> If you visit again from another phone or after clearing your browser, enter it to see your earlier photos again.</p>
      <div class="code" id="code"></div>
    </div>
    <button class="btn" id="again" type="button">Add more photos</button>
  </div>
</div>

<div class="card" id="mine" <?= $photos ? '' : 'hidden' ?>>
  <h2>Your photos <span class="muted small">(<span id="mineCount"><?= count($photos) ?></span>)</span></h2>
  <div class="mygrid" id="mineGrid">
  <?php foreach ($photos as $p): ?>
    <div class="mycard" data-id="<?= (int)$p['id'] ?>"><img src="<?= e(img_url($p['image'])) ?>" alt="Your photo"><button class="del" type="button" data-del="<?= (int)$p['id'] ?>">Delete</button></div>
  <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <h2>Visiting from a new phone?</h2>
  <form id="recoverForm" class="inline"><input name="code" placeholder="Recovery code e.g. 1042-K7M3QXAB" autocomplete="off" required><button class="btn ghost" type="submit">Find my photos</button></form>
  <p id="recMsg" class="form-msg"></p>
</div>

<div class="card privacy">
  <h2>Your privacy</h2>
  <ul>
    <li>We store your <b>name</b> and <b>photos</b> - nothing else. No email, phone or account.</li>
    <li>Photos are shown <b>publicly</b> on the event display screen for <?= $secs ?> s each. Location data inside photos (EXIF) is removed.</li>
    <li>Photos are deleted automatically after <?= (int)setting('guest_retention_days', '30') ?: 'never (set by admin)' ?> day(s). You can delete one photo or <b>everything</b> any time.</li>
    <li>This browser is remembered with a random cookie so we can recognise you next time.</li>
  </ul>
  <?php if ($guest): ?><button class="btn danger" id="forgetMe" type="button">Delete my name and all my photos</button><?php endif; ?>
</div>
</main>
<script>window.APP={api:"<?= url('api') ?>",maxFiles:<?= MAX_FILES_PER_UPLOAD ?>,maxMb:<?= (float)MAX_UPLOAD_MB ?>};</script>
<script src="<?= url('assets/js/share.js') ?>"></script>
</body></html>
