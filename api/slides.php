<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$rows = db()->query('SELECT id, title, caption, image FROM slides WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
foreach ($rows as &$r) { $r['url'] = img_url($r['image']); unset($r['image']); }
json_out(['success' => true, 'interval' => (int)setting('slide_interval', '5000'), 'slides' => $rows]);
