<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['success' => false, 'message' => 'Invalid request.'], 405);
if (!csrf_verify()) json_out(['success' => false, 'message' => 'Session expired. Please refresh the page.'], 403);
if (!empty($_POST['website'])) json_out(['success' => true, 'message' => 'Thank you!']); // honeypot
if (time() - ($_SESSION['last_msg'] ?? 0) < 30) json_out(['success' => false, 'message' => 'Please wait a little before sending another message.'], 429);

$name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? '');
$subject = trim($_POST['subject'] ?? ''); $message = trim($_POST['message'] ?? '');
if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL))
    json_out(['success' => false, 'message' => 'Please enter your name, a valid email and a message.'], 422);
if (mb_strlen($message) > 3000) json_out(['success' => false, 'message' => 'Message is too long.'], 422);

db()->prepare('INSERT INTO contact_messages (name,email,subject,message,ip_address) VALUES (?,?,?,?,?)')
    ->execute([mb_substr($name, 0, 100), mb_substr($email, 0, 150), mb_substr($subject, 0, 150), $message, client_ip()]);
$_SESSION['last_msg'] = time();
json_out(['success' => true, 'message' => 'Thank you! Your message has been sent.']);
