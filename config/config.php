<?php
/**
 * Global configuration - edit database credentials below.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'visitor_photo_slideshow');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NAME', 'Visitor Photo Slideshow');
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . '/uploads');
define('MAX_UPLOAD_MB', 5);
define('DEFAULT_ADMIN_PASSWORD', 'admin');   // used only to block reuse of the default password

date_default_timezone_set('Asia/Kolkata');

// Auto-detect base URL so the app works in web root or any sub-folder.
$docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
$root    = str_replace('\\', '/', ROOT_PATH);
define('BASE_URL', ($docRoot !== '' && strpos($root, $docRoot) === 0) ? substr($root, strlen($docRoot)) : '');

// Set to true only while debugging
define('APP_DEBUG', false);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(APP_DEBUG ? E_ALL : E_ALL & ~E_NOTICE & ~E_DEPRECATED);
