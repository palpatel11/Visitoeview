<?php
/**
 * Global configuration - edit database credentials below.
 */
/** Minimal .env loader (KEY=VALUE per line, # comments). Real environment variables win. */
function env_load(string $file): void
{
    if (!is_readable($file)) return;
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        $v = trim($v, "\"'");
        if (getenv($k) === false) { putenv("$k=$v"); $_ENV[$k] = $v; }
    }
}
function env(string $key, $default = null)
{
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}
env_load(dirname(__DIR__) . '/.env');

define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_NAME', env('DB_NAME', 'visitor_photo_slideshow'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));

define('APP_NAME', 'Visitor Photo Slideshow');
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . '/uploads');
define('DEFAULT_ADMIN_PASSWORD', 'admin');   // used only to block reuse of the default password

// ---- Guest photo sharing limits (all overridable in .env) ----
define('MAX_UPLOAD_MB',        (float)env('MAX_UPLOAD_MB', 5));       // per file
define('MAX_FILES_PER_UPLOAD', (int)env('MAX_FILES_PER_UPLOAD', 5));  // per request
define('MAX_IMAGE_PIXELS',     (int)env('MAX_IMAGE_PIXELS', 25000000)); // decoded size guard (25 MP, ~125 MB of RAM while decoding)
define('GUEST_MAX_PHOTOS',     (int)env('GUEST_MAX_PHOTOS', 30));     // live photos per visitor
define('UPLOADS_PER_HOUR_IP',  (int)env('UPLOADS_PER_HOUR_IP', 60));  // photos per IP per hour
define('DISPLAY_MAX_EDGE',     (int)env('DISPLAY_MAX_EDGE', 1920));   // stored image max width/height
define('APP_ENV',              env('APP_ENV', 'production'));

date_default_timezone_set('Asia/Kolkata');

// Auto-detect base URL so the app works in web root or any sub-folder.
$docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
$root    = str_replace('\\', '/', ROOT_PATH);
define('BASE_URL', ($docRoot !== '' && strpos($root, $docRoot) === 0) ? substr($root, strlen($docRoot)) : '');

// Set to true only while debugging
define('APP_DEBUG', APP_ENV === 'development');
ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(APP_DEBUG ? E_ALL : E_ALL & ~E_NOTICE & ~E_DEPRECATED);
