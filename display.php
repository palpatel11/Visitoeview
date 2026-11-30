<?php
require_once __DIR__ . '/includes/bootstrap.php';
$shareUrl = (!empty($_SERVER['HTTPS']) ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('share.php');
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Live Slideshow - <?= e(setting('site_title', APP_NAME)) ?></title>
<link rel="stylesheet" href="<?= url('assets/css/display.css') ?>">
</head><body>
<div id="stage">
  <div class="layer" id="layerA"><div class="bg"></div><img alt=""></div>
  <div class="layer" id="layerB"><div class="bg"></div><img alt=""></div>
</div>
<div id="caption" class="caption" hidden><span id="badge" class="badge" hidden></span><div id="who"></div></div>
<div id="idle" class="idle" hidden><h1 id="idleTitle"><?= e(setting('display_title', 'Share your photo!')) ?></h1><p>Open <b id="idleUrl"><?= e($shareUrl) ?></b> on your phone</p><p class="dim">Waiting for the first photo...</p></div>
<div class="corner">Add your photo: <b><?= e($shareUrl) ?></b></div>
<div id="conn" class="conn" hidden>Reconnecting...</div>
<script>window.APP={api:"<?= url('api') ?>"};</script>
<script src="<?= url('assets/js/display.js') ?>"></script>
</body></html>
