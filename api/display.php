<?php
/**
 * Polled by display.php every ~2 s.
 *   ?after=<id>     -> spotlights (completed uploads) the screen has not played yet
 *   ?ambient=1      -> also return the general rotation (random live photos)
 * Without `after` the screen is just starting: it gets the current max id (nothing is replayed) + ambient.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guest.php';
header('Cache-Control: no-store');
if (random_int(1, 300) === 1) { try { purge_expired(); } catch (Throwable $e) { error_log($e->getMessage()); } }

$pdo = db();
$max = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) FROM spotlights')->fetchColumn();
$out = ['success' => true, 'duration' => max(3, min(60, (int)setting('display_seconds', '8'))), 'max_id' => $max,
        'title' => setting('display_title', 'Share your photo!'), 'spotlights' => [], 'ambient' => []];

if (isset($_GET['after'])) {
    $after = max(0, (int)$_GET['after']);
    // The 15 s overlap window protects against a transaction that committed AFTER a higher id was already seen;
    // the client de-duplicates by spotlight id.
    $st = $pdo->prepare("SELECT s.id, s.returning_visitor, g.display_name FROM spotlights s JOIN guests g ON g.id = s.guest_id
                         WHERE s.id > ? OR s.created_at >= (NOW() - INTERVAL 15 SECOND) ORDER BY s.id ASC LIMIT 25");
    $st->execute([$after]);
    $rows = $st->fetchAll();
    if ($rows) {
        $ids = array_map(fn($r) => (int)$r['id'], $rows);
        $q = $pdo->query("SELECT sp.spotlight_id, sp.is_previous, p.id, p.image FROM spotlight_photos sp JOIN guest_photos p ON p.id = sp.photo_id
                          WHERE sp.spotlight_id IN (" . implode(',', $ids) . ") AND p.status = 'live' ORDER BY sp.spotlight_id, sp.position");
        $by = [];
        foreach ($q as $r) $by[$r['spotlight_id']][] = ['id' => (int)$r['id'], 'url' => img_url($r['image']), 'previous' => (bool)$r['is_previous']];
        foreach ($rows as $r) {
            if (empty($by[$r['id']])) continue;
            $out['spotlights'][] = ['id' => (int)$r['id'], 'name' => $r['display_name'], 'returning' => (bool)$r['returning_visitor'], 'photos' => $by[$r['id']]];
        }
    }
}
if (!isset($_GET['after']) || !empty($_GET['ambient'])) {
    $q = $pdo->query("SELECT p.id, p.image, g.display_name FROM guest_photos p JOIN guests g ON g.id = p.guest_id WHERE p.status = 'live' ORDER BY RAND() LIMIT 60");
    foreach ($q as $r) $out['ambient'][] = ['id' => (int)$r['id'], 'url' => img_url($r['image']), 'name' => $r['display_name']];
}
json_out($out);
