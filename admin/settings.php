<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$fields = [
 'site_title' => ['Site title', 'text'], 'meta_description' => ['Meta description (SEO)', 'text'], 'primary_color' => ['Theme colour', 'color'],
 'slide_interval' => ['Slideshow interval (milliseconds, 2000-15000)', 'number'], 'contact_email' => ['Contact email', 'email'], 'contact_phone' => ['Contact phone', 'text'],
 'contact_address' => ['Address', 'text'], 'facebook_url' => ['Facebook URL', 'url'], 'instagram_url' => ['Instagram URL', 'url'],
 'display_title' => ['Display screen title (shown when idle)', 'text'], 'display_seconds' => ['Seconds each photo is shown on the display (3-60)', 'number'],
 'display_previous_max' => ['Earlier photos replayed for a returning visitor (0-20)', 'number'], 'guest_retention_days' => ['Delete guest photos after N days (0 = never)', 'number'],
 'consent_text' => ['Consent text shown to visitors (changing it asks everyone to agree again)', 'textarea'],
 'allow_registration' => ['Allow visitor registration', 'select'], 'visitor_auto_approve' => ['Publish visitor photos without approval', 'select'], 'visitor_max_photos' => ['Max photos per visitor (1-100)', 'number'],
 'twitter_url' => ['Twitter / X URL', 'url'], 'linkedin_url' => ['LinkedIn URL', 'url'], 'footer_text' => ['Footer text', 'text'],
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { flash('error', 'Session expired.'); redirect('admin/settings.php'); }
    $up = db()->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    foreach ($fields as $k => [$l, $t]) {
        $v = trim($_POST[$k] ?? '');
        if ($k === 'display_seconds') $v = (string)min(60, max(3, (int)$v));
        if ($k === 'display_previous_max') $v = (string)min(20, max(0, (int)$v));
        if ($k === 'guest_retention_days') $v = (string)min(3650, max(0, (int)$v));
        if ($k === 'consent_text' && mb_strlen($v) < 20) continue;
        if ($k === 'slide_interval') $v = (string)min(15000, max(2000, (int)$v));
        if ($t === 'select') $v = $v === '1' ? '1' : '0';
        if ($k === 'visitor_max_photos') $v = (string)min(100, max(1, (int)$v));
        if ($k === 'primary_color' && !preg_match('/^#[0-9a-f]{6}$/i', $v)) $v = '#2563eb';
        if ($t === 'url' && $v !== '' && !preg_match('#^https?://#i', $v)) $v = '';
        $up->execute([$k, $v]);
    }
    flash('success', 'Settings saved.'); redirect('admin/settings.php');
}
$pageTitle = 'Site Settings';
include __DIR__ . '/partials/header.php';
?>
<div class="card"><form method="post"><?= csrf_field() ?><div class="two">
<?php foreach ($fields as $k => [$l, $t]): ?><label><?= e($l) ?><?php if ($t === 'textarea'): ?><textarea name="<?= $k ?>" rows="5"><?= e(setting($k)) ?></textarea><?php elseif ($t === 'select'): ?><select name="<?= $k ?>"><option value="1"<?= setting($k) === '1' ? ' selected' : '' ?>>Yes</option><option value="0"<?= setting($k) !== '1' ? ' selected' : '' ?>>No</option></select><?php else: ?><input type="<?= $t ?>" name="<?= $k ?>" value="<?= e(setting($k)) ?>"><?php endif; ?></label><?php endforeach; ?>
</div><button class="btn">Save settings</button></form></div>
<?php include __DIR__ . '/partials/footer.php'; ?>
