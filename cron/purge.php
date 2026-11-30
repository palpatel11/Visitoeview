<?php
/** Retention job. Run daily:  0 3 * * *  php /path/to/cron/purge.php   (CLI only) */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guest.php';
$r = purge_expired();
echo date('c') . ' purged ' . $r['photos_removed'] . " expired photo(s)\n";
