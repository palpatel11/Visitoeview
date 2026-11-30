<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guest.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['success' => false, 'message' => 'POST only.'], 405);

// If the body exceeded post_max_size PHP silently empties $_POST/$_FILES - detect it and explain.
$len = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
$post_max = (function () { $v = trim(ini_get('post_max_size')); $n = (int)$v; switch (strtolower(substr($v, -1))) { case 'g': $n *= 1024; case 'm': $n *= 1024; case 'k': $n *= 1024; } return $n; })();
if ($len > 0 && $post_max > 0 && $len > $post_max) json_out(['success' => false, 'code' => 'too_big', 'message' => 'The upload is too large for this server. Please send fewer or smaller photos.'], 413);

if (!csrf_verify()) json_out(['success' => false, 'code' => 'csrf', 'message' => 'Session expired. Please reload the page and try again.'], 403);
if (!empty($_POST['website'])) json_out(['success' => true, 'message' => 'Thank you!', 'uploaded' => 0]); // honeypot

[$status, $payload] = handle_guest_upload($_POST, $_FILES, current_guest());
json_out($payload, $status);
