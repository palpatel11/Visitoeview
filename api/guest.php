<?php
/** Visitor self-service: who am I, delete my photo, forget me, recover on a new device, new recovery code. */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guest.php';

$guest = current_guest();
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!$guest) json_out(['success' => true, 'known' => false]);
    $photos = array_map(fn($p) => ['id' => (int)$p['id'], 'url' => img_url($p['image']), 'created_at' => $p['created_at']], guest_live_photos((int)$guest['id']));
    json_out(['success' => true, 'known' => true, 'name' => $guest['display_name'], 'visits' => (int)$guest['visit_count'], 'photos' => $photos]);
}
if (!csrf_verify()) json_out(['success' => false, 'message' => 'Session expired. Please reload the page.'], 403);

switch ($_POST['action'] ?? '') {
    case 'delete_photo':
        if (!$guest) json_out(['success' => false, 'message' => 'Not recognised on this device.'], 401);
        json_out(['success' => delete_guest_photo((int)($_POST['id'] ?? 0), (int)$guest['id'])]);
    case 'forget_me':
        if (!$guest) json_out(['success' => false, 'message' => 'Not recognised on this device.'], 401);
        delete_guest_everything((int)$guest['id']); clear_guest_cookie();
        json_out(['success' => true, 'message' => 'Your name and all your photos were deleted.']);
    case 'forget_device':   // "not me": stop recognising THIS browser only (other devices and the data stay)
        if (!empty($_COOKIE[GUEST_COOKIE])) db()->prepare('DELETE FROM guest_devices WHERE token_hash = ?')->execute([token_hash((string)$_COOKIE[GUEST_COOKIE])]);
        clear_guest_cookie(); json_out(['success' => true]);
    case 'new_code':
        if (!$guest) json_out(['success' => false, 'message' => 'Not recognised on this device.'], 401);
        [$code, $hash] = new_recovery_code((int)$guest['id']);
        db()->prepare('UPDATE guests SET code_hash = ? WHERE id = ?')->execute([$hash, $guest['id']]);
        json_out(['success' => true, 'recovery_code' => $code]);
    case 'recover':
        if (login_locked('guest')) json_out(['success' => false, 'message' => 'Too many wrong codes. Try again in 15 minutes.'], 429);
        $parsed = parse_recovery_code((string)($_POST['code'] ?? ''));
        $g = null;
        if ($parsed) { $st = db()->prepare('SELECT * FROM guests WHERE id = ?'); $st->execute([$parsed[0]]); $g = $st->fetch(); }
        if (!$g || !verify_recovery_code((string)$_POST['code'], (int)$g['id'], $g['code_hash'])) {
            log_failed_login('code:' . substr((string)($_POST['code'] ?? ''), 0, 12), 'guest');
            json_out(['success' => false, 'message' => 'That code was not recognised.'], 404);
        }
        // Add THIS device; the visitor's other devices keep working.
        set_guest_cookie(add_guest_device((int)$g['id']));
        db()->prepare('UPDATE guests SET last_seen_at = NOW() WHERE id = ?')->execute([$g['id']]);
        db()->prepare("DELETE FROM login_attempts WHERE ip_address = ? AND scope = 'guest'")->execute([client_ip()]);
        json_out(['success' => true, 'name' => $g['display_name']]);
    default:
        json_out(['success' => false, 'message' => 'Unknown action.'], 400);
}
