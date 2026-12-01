<?php
/** Guest (photo sharer) logic: identity, upload handling, deletion, retention. */
require_once __DIR__ . '/guest_lib.php';
require_once __DIR__ . '/images.php';

const GUEST_COOKIE = 'vps_guest';

function guest_cookie_opts(int $expires): array {
    return ['expires' => $expires, 'path' => BASE_URL === '' ? '/' : BASE_URL . '/', 'httponly' => true,
            'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])];
}
function set_guest_cookie(string $token): void {
    setcookie(GUEST_COOKIE, $token, guest_cookie_opts(time() + 365 * 86400));
    $_COOKIE[GUEST_COOKIE] = $token;
}
function clear_guest_cookie(): void {
    setcookie(GUEST_COOKIE, '', guest_cookie_opts(time() - 3600));
    unset($_COOKIE[GUEST_COOKIE]);
}

function consent_text(): string { return setting('consent_text'); }
function consent_version(): string { return hash('sha256', consent_text()); }

/** Identify the returning visitor from the cookie (one guest can have several devices). Counts one visit per browser session. */
function current_guest(): ?array {
    $tok = $_COOKIE[GUEST_COOKIE] ?? '';
    if (!is_string($tok) || !preg_match('/^[a-f0-9]{64}$/', $tok)) return null;
    $st = db()->prepare('SELECT g.* FROM guest_devices d JOIN guests g ON g.id = d.guest_id WHERE d.token_hash = ? LIMIT 1');
    $st->execute([token_hash($tok)]);
    $g = $st->fetch();
    if (!$g) return null;
    if (empty($_SESSION['guest_seen_' . $g['id']])) {
        db()->prepare('UPDATE guests SET visit_count = visit_count + 1, last_seen_at = NOW() WHERE id = ?')->execute([$g['id']]);
        db()->prepare('UPDATE guest_devices SET last_seen_at = NOW() WHERE token_hash = ?')->execute([token_hash($tok)]);
        $_SESSION['guest_seen_' . $g['id']] = 1;
        $g['visit_count']++;
    }
    return $g;
}

/** Register a new device for a guest and return its raw cookie token. Keeps at most 10 devices per guest. */
function add_guest_device(int $guestId): string {
    $token = new_guest_token();
    db()->prepare('INSERT INTO guest_devices (guest_id, token_hash) VALUES (?, ?)')->execute([$guestId, token_hash($token)]);
    db()->prepare('DELETE FROM guest_devices WHERE guest_id = ? AND id NOT IN (SELECT id FROM (SELECT id FROM guest_devices WHERE guest_id = ? ORDER BY id DESC LIMIT 10) x)')->execute([$guestId, $guestId]);
    return $token;
}

function guest_live_photos(int $guestId, int $limit = 100): array {
    $st = db()->prepare("SELECT id, image, created_at FROM guest_photos WHERE guest_id = ? AND status = 'live' ORDER BY id DESC LIMIT " . max(1, $limit));
    $st->execute([$guestId]);
    return $st->fetchAll();
}

function remove_photo_file(?string $path): void { delete_upload($path); }

function delete_guest_photo(int $photoId, ?int $onlyGuestId = null): bool {
    $sql = 'SELECT id, image FROM guest_photos WHERE id = ?' . ($onlyGuestId ? ' AND guest_id = ?' : '');
    $st = db()->prepare($sql); $st->execute($onlyGuestId ? [$photoId, $onlyGuestId] : [$photoId]);
    $p = $st->fetch();
    if (!$p) return false;
    db()->prepare('DELETE FROM guest_photos WHERE id = ?')->execute([$photoId]);
    remove_photo_file($p['image']);
    return true;
}

/** "Forget me": delete the guest, every photo row (cascade) and every file. */
function delete_guest_everything(int $guestId): void {
    $st = db()->prepare('SELECT image FROM guest_photos WHERE guest_id = ?'); $st->execute([$guestId]);
    $files = $st->fetchAll(PDO::FETCH_COLUMN);
    db()->prepare('DELETE FROM guests WHERE id = ?')->execute([$guestId]);
    foreach ($files as $f) remove_photo_file($f);
}

/** Retention: delete expired photos, idle guests with no photos, old spotlights. Safe to run often. */
function purge_expired(): array {
    $days = (int)setting('guest_retention_days', '30');
    $removed = 0;
    if ($days > 0) {
        $st = db()->prepare('SELECT id, image FROM guest_photos WHERE created_at < (NOW() - INTERVAL ' . $days . ' DAY) LIMIT 500');
        $st->execute();
        foreach ($st->fetchAll() as $p) { db()->prepare('DELETE FROM guest_photos WHERE id = ?')->execute([$p['id']]); remove_photo_file($p['image']); $removed++; }
        db()->exec('DELETE g FROM guests g LEFT JOIN guest_photos p ON p.guest_id = g.id WHERE p.id IS NULL AND g.last_seen_at < (NOW() - INTERVAL ' . $days . ' DAY)');
    }
    db()->exec('DELETE FROM spotlights WHERE created_at < (NOW() - INTERVAL 2 DAY)');
    return ['photos_removed' => $removed];
}

function upload_error_text(int $code): string {
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) return 'The file is too large (maximum ' . rtrim(rtrim(number_format(MAX_UPLOAD_MB, 1), '0'), '.') . ' MB).';
    if ($code === UPLOAD_ERR_PARTIAL) return 'The upload was interrupted. Please try again.';
    return 'The upload failed (code ' . $code . ').';
}

/**
 * Handle one "name + photos" submission.
 * Order of work matters for concurrency (see ARCHITECTURE.md):
 *   1. validate + re-encode every file WITHOUT touching the database (CPU heavy, no locks held)
 *   2. one short transaction: create/lock guest, enforce per-guest cap, insert photos, insert ONE spotlight
 * @return array [httpStatus, payload]
 */
function handle_guest_upload(array $post, array $files, ?array $guest): array {
    $err = fn(int $c, string $m, array $x = []) => [$c, ['success' => false, 'message' => $m] + $x];

    $needConsent = !$guest || $guest['consent_version'] !== consent_version();
    if ($needConsent && ($post['consent'] ?? '') !== '1') return $err(422, 'Please tick the consent box to continue.', ['code' => 'consent']);

    $name = clean_display_name((string)($post['name'] ?? ''));
    if ($name === null && $guest) $name = $guest['display_name'];
    if ($name === null) return $err(422, 'Please enter your name.', ['code' => 'name']);

    $list = array_values(array_filter(files_list($files['photos'] ?? []), fn($f) => $f['error'] !== UPLOAD_ERR_NO_FILE));
    if (!$list) return $err(422, 'Please choose at least one photo.', ['code' => 'files']);
    if (count($list) > MAX_FILES_PER_UPLOAD) return $err(422, 'You can send up to ' . MAX_FILES_PER_UPLOAD . ' photos at a time.', ['code' => 'too_many']);

    $st = db()->prepare('SELECT COUNT(*) FROM guest_photos WHERE ip_address = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
    $st->execute([client_ip()]);
    if ((int)$st->fetchColumn() + count($list) > UPLOADS_PER_HOUR_IP) return $err(429, 'Too many photos from this network in the last hour. Please try again later.', ['code' => 'rate']);

    // ---- 1. validate + normalise (no DB work yet) ----
    $ready = []; $errors = [];
    foreach ($list as $f) {
        if ($f['error'] !== UPLOAD_ERR_OK) { $errors[] = ['file' => $f['name'], 'error' => upload_error_text($f['error'])]; continue; }
        if (!is_uploaded_file($f['tmp_name'])) { $errors[] = ['file' => $f['name'], 'error' => 'Invalid upload.']; continue; }
        $r = normalise_image($f['tmp_name']);
        if (!$r['ok']) { $errors[] = ['file' => $f['name'], 'error' => $r['error']]; continue; }
        $path = store_image_bytes($r['data'], 'guests');
        if (!$path) { $errors[] = ['file' => $f['name'], 'error' => 'The server could not save this photo.']; continue; }
        $ready[] = $r + ['path' => $path, 'file' => $f['name']];
    }
    if (!$ready) return $err(422, $errors[0]['error'] ?? 'None of the photos could be used.', ['code' => 'invalid', 'errors' => $errors]);

    // ---- 2. short transaction ----
    $pdo = db(); $token = null; $code = null; $inserted = []; $previous = [];
    $returning = (bool)$guest;
    try {
        $pdo->beginTransaction();
        if (!$guest) {
            $pdo->prepare('INSERT INTO guests (display_name, consent_version, consent_at) VALUES (?,?,NOW())')
                ->execute([$name, consent_version()]);
            $gid = (int)$pdo->lastInsertId();
            $token = add_guest_device($gid);
            [$code, $hash] = new_recovery_code($gid);
            $pdo->prepare('UPDATE guests SET code_hash = ? WHERE id = ?')->execute([$hash, $gid]);
        } else {
            $gid = (int)$guest['id'];
            $pdo->prepare('SELECT id FROM guests WHERE id = ? FOR UPDATE')->execute([$gid]); // serialise same-visitor uploads
            $pdo->prepare('UPDATE guests SET display_name = ?, consent_version = ?, consent_at = IF(consent_version = ?, consent_at, NOW()) WHERE id = ?')
                ->execute([$name, consent_version(), consent_version(), $gid]);
        }
        $c = $pdo->prepare("SELECT COUNT(*) FROM guest_photos WHERE guest_id = ? AND status = 'live'"); $c->execute([$gid]);
        $room = max(0, GUEST_MAX_PHOTOS - (int)$c->fetchColumn());

        $ins = $pdo->prepare('INSERT INTO guest_photos (guest_id, image, size_bytes, width, height, sha256, ip_address) VALUES (?,?,?,?,?,?,?)');
        $toDelete = [];
        foreach ($ready as $p) {
            if (count($inserted) >= $room) { $toDelete[] = $p['path']; $errors[] = ['file' => $p['file'], 'error' => 'Photo limit reached (' . GUEST_MAX_PHOTOS . '). Delete an old photo first.']; continue; }
            try {
                $ins->execute([$gid, $p['path'], $p['bytes'], $p['width'], $p['height'], $p['sha256'], client_ip()]);
                $inserted[] = (int)$pdo->lastInsertId();
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) == 1062) { $toDelete[] = $p['path']; $errors[] = ['file' => $p['file'], 'error' => 'You already uploaded this photo.']; continue; }
                throw $e;
            }
        }
        if (!$inserted) {
            $pdo->rollBack();
            foreach ($ready as $p) remove_photo_file($p['path']);
            return $err(422, $errors[0]['error'] ?? 'No photo could be saved.', ['code' => 'rejected', 'errors' => $errors]);
        }
        $prevMax = max(0, min(20, (int)setting('display_previous_max', '5')));
        if ($prevMax > 0) {
            $q = $pdo->prepare("SELECT id FROM guest_photos WHERE guest_id = ? AND status = 'live' AND id NOT IN (" . implode(',', $inserted) . ") ORDER BY id DESC LIMIT " . $prevMax);
            $q->execute([$gid]);
            $previous = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
        }
        $pdo->prepare('INSERT INTO spotlights (guest_id, returning_visitor) VALUES (?, ?)')->execute([$gid, $returning ? 1 : 0]);
        $sid = (int)$pdo->lastInsertId();
        $sp = $pdo->prepare('INSERT INTO spotlight_photos (spotlight_id, photo_id, position, is_previous) VALUES (?,?,?,?)');
        $pos = 0;
        foreach ($inserted as $id) $sp->execute([$sid, $id, $pos++, 0]);
        foreach ($previous as $id) $sp->execute([$sid, $id, $pos++, 1]);
        $pdo->commit();
        foreach ($toDelete as $path) remove_photo_file($path);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        foreach ($ready as $p) remove_photo_file($p['path']);
        error_log('guest upload failed: ' . $e->getMessage());
        return $err(500, 'Something went wrong on our side. Please try again.', ['code' => 'server']);
    }
    if ($token) set_guest_cookie($token);
    $secs = (int)setting('display_seconds', '8');
    return [200, ['success' => true, 'name' => $name, 'uploaded' => count($inserted), 'previous_queued' => count($previous),
        'returning' => $returning, 'recovery_code' => $code, 'errors' => $errors, 'display_seconds' => $secs,
        'message' => count($inserted) . ' photo' . (count($inserted) > 1 ? 's' : '') . ' sent to the screen!']];
}
