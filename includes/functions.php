<?php
/** Helper functions shared by public site and admin panel. */

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): void { header('Location: ' . url($path)); exit; }
function client_ip(): string { return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45); }

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_verify(): bool {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($t) && hash_equals($_SESSION['csrf'] ?? '', $t);
}

/* ---------- Flash messages ---------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function flash_render(): string {
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as $f) $out .= '<div class="alert alert-' . e($f['type']) . '">' . e($f['msg']) . '</div>';
    unset($_SESSION['flash']);
    return $out;
}

/* ---------- Settings ---------- */
function settings(): array {
    static $cache = null;
    if ($cache === null) {
        $cache = db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $cache;
}
function setting(string $key, string $default = ''): string { return settings()[$key] ?? $default; }

/* ---------- Uploads ---------- */
function img_url(?string $path): string { return $path ? url($path) : ''; }

/**
 * Validate & store an uploaded image. Returns [relativePath|null, errorMessage|null]
 */
function upload_image(array $file, string $folder): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'Upload failed (error code ' . $file['error'] . ').'];
    if ($file['size'] > MAX_UPLOAD_MB * 1024 * 1024) return [null, 'Image is larger than ' . MAX_UPLOAD_MB . ' MB.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $map  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!isset($map[$mime]) || !@getimagesize($file['tmp_name'])) return [null, 'Only JPG, PNG, WEBP or GIF images are allowed.'];
    $folder = preg_replace('/[^a-z]/', '', $folder);
    $dir = UPLOAD_DIR . '/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) return [null, 'Upload folder is not writable.'];
    $name = date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $map[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) return [null, 'Could not save the image. Check folder permissions.'];
    return ['uploads/' . $folder . '/' . $name, null];
}
function delete_upload(?string $path): void {
    if (!$path || strpos($path, 'uploads/') !== 0 || strpos($path, '..') !== false) return;
    $full = ROOT_PATH . '/' . $path;
    if (is_file($full)) @unlink($full);
}

/** Normalise PHP's multi-file $_FILES array into a list of single-file arrays. */
function files_list(array $f): array {
    $out = [];
    if (!isset($f['name']) || !is_array($f['name'])) return $out;
    foreach ($f['name'] as $i => $n) {
        $out[] = ['name' => $n, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}

function json_out(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}
