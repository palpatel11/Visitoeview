<?php
/** Admin AJAX endpoint: toggles and deletes. POST only, CSRF protected. */
require_once __DIR__ . '/../includes/bootstrap.php';
if (!admin_logged_in() || !empty($_SESSION['must_change'])) json_out(['success' => false, 'message' => 'Unauthorized'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) json_out(['success' => false, 'message' => 'Invalid request'], 403);
$id = (int)($_POST['id'] ?? 0);
switch ($_POST['action'] ?? '') {
    case 'toggle_slide':
        db()->prepare('UPDATE slides SET is_active = 1 - is_active WHERE id=?')->execute([$id]); break;
    case 'toggle_image':
        db()->prepare('UPDATE gallery_images SET is_active = 1 - is_active WHERE id=?')->execute([$id]); break;
    case 'delete_slide':
        $s = db()->prepare('SELECT image FROM slides WHERE id=?'); $s->execute([$id]); delete_upload($s->fetchColumn() ?: null);
        db()->prepare('DELETE FROM slides WHERE id=?')->execute([$id]); break;
    case 'delete_image':
        $s = db()->prepare('SELECT image FROM gallery_images WHERE id=?'); $s->execute([$id]); delete_upload($s->fetchColumn() ?: null);
        db()->prepare('DELETE FROM gallery_images WHERE id=?')->execute([$id]); break;
    case 'hide_guest_photo':
        db()->prepare("UPDATE guest_photos SET status='removed' WHERE id=?")->execute([$id]); break;
    case 'show_guest_photo':
        db()->prepare("UPDATE guest_photos SET status='live' WHERE id=?")->execute([$id]); break;
    case 'delete_guest_photo':
        require_once __DIR__ . '/../includes/guest.php'; delete_guest_photo($id); break;
    case 'delete_guest':
        require_once __DIR__ . '/../includes/guest.php'; delete_guest_everything($id); break;
    case 'approve_photo':
        db()->prepare("UPDATE visitor_photos SET status='approved', reviewed_at=NOW() WHERE id=?")->execute([$id]); break;
    case 'reject_photo':
        db()->prepare("UPDATE visitor_photos SET status='rejected', reviewed_at=NOW() WHERE id=?")->execute([$id]); break;
    case 'delete_vphoto':
        $s = db()->prepare('SELECT image FROM visitor_photos WHERE id=?'); $s->execute([$id]); delete_upload($s->fetchColumn() ?: null);
        db()->prepare('DELETE FROM visitor_photos WHERE id=?')->execute([$id]); break;
    case 'toggle_user':
        db()->prepare('UPDATE users SET is_active = 1 - is_active WHERE id=?')->execute([$id]); break;
    case 'delete_user':
        delete_user_files($id);
        db()->prepare('DELETE FROM users WHERE id=?')->execute([$id]); break;
    case 'read_message':
        db()->prepare('UPDATE contact_messages SET is_read=1 WHERE id=?')->execute([$id]); break;
    case 'delete_message':
        db()->prepare('DELETE FROM contact_messages WHERE id=?')->execute([$id]); break;
    default: json_out(['success' => false, 'message' => 'Unknown action'], 400);
}
json_out(['success' => true]);
