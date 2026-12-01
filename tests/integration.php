<?php
/**
 * End-to-end tests against a running server:   php tests/integration.php http://127.0.0.1:8081 [http://127.0.0.1:8082]
 * (use tests/run_all.sh which prepares a throw-away database and servers).
 * 2nd URL (optional) = server started with UPLOADS_PER_HOUR_IP=3 for the rate-limit test.
 */
$base = rtrim($argv[1] ?? 'http://127.0.0.1:8081', '/');
$rateBase = isset($argv[2]) ? rtrim($argv[2], '/') : null;
$tmp = __DIR__ . '/tmp'; if (!is_dir($tmp)) mkdir($tmp, 0755, true);
$pass = 0; $fail = 0;
function t(string $n, bool $ok, string $d = ''): void { global $pass, $fail; if ($ok) { $pass++; echo "  PASS  $n\n"; } else { $fail++; echo "  FAIL  $n  $d\n"; } }

/** One simulated browser (own cookie jar). */
class Browser {
    public string $jar; public string $base; public ?string $csrf = null;
    function __construct(string $base) { $this->base = $base; $this->jar = tempnam(__DIR__ . '/tmp', 'jar'); }
    function ch(string $path) {
        $c = curl_init($this->base . $path);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_TIMEOUT => 60, CURLOPT_HEADER => 0]);
        return $c;
    }
    function get(string $path): array { $c = $this->ch($path); $b = curl_exec($c); $s = curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c); return [$s, $b]; }
    function json(string $path): array { [$s, $b] = $this->get($path); return (array)json_decode($b, true); }
    function token(): string { if (!$this->csrf) { [, $h] = $this->get('/share.php'); preg_match('/csrf-token" content="([a-f0-9]+)"/', $h, $m); $this->csrf = $m[1] ?? ''; } return $this->csrf; }
    function postRequest(string $path, array $fields, bool $withCsrf = true) {
        $c = $this->ch($path); curl_setopt($c, CURLOPT_POST, 1); curl_setopt($c, CURLOPT_POSTFIELDS, $fields);
        if ($withCsrf) curl_setopt($c, CURLOPT_HTTPHEADER, ['X-CSRF-Token: ' . $this->token()]);
        return $c;
    }
    function post(string $path, array $fields, bool $withCsrf = true): array {
        $c = $this->postRequest($path, $fields, $withCsrf); $b = curl_exec($c); $s = curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c);
        return [$s, (array)json_decode((string)$b, true), (string)$b];
    }
    function upload(array $files, array $extra = []): array {
        $f = $extra; foreach (array_values($files) as $i => $p) $f["photos[$i]"] = new CURLFile($p, 'image/jpeg', basename($p));
        return $this->post('/api/upload.php', $f);
    }
}
function photo(string $name, int $w = 640, int $h = 480, bool $noisy = false): string {
    global $tmp; $f = "$tmp/$name.jpg"; $im = imagecreatetruecolor($w, $h);
    mt_srand(crc32($name)); imagefill($im, 0, 0, imagecolorallocate($im, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)));
    for ($i = 0; $i < 25; $i++) imagefilledellipse($im, mt_rand(0, $w), mt_rand(0, $h), mt_rand(30, 200), mt_rand(30, 200), imagecolorallocate($im, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)));
    imagestring($im, 5, 10, 10, $name, 0xFFFFFF); imagejpeg($im, $f, 90); imagedestroy($im); return $f;
}
function spots(Browser $b, int $after): array { return $b->json("/api/display.php?after=$after")['spotlights'] ?? []; }
$CONSENT = ['consent' => '1'];

echo "Pages & consent\n";
$A = new Browser($base);
[$s, $html] = $A->get('/share.php');
t('share page loads', $s === 200 && strpos($html, 'Put your photo on the big screen') !== false);
t('consent text and privacy notice shown to a new visitor', strpos($html, 'shown publicly') !== false && strpos($html, 'Your privacy') !== false);
[$s] = $A->get('/display.php'); t('display page loads', $s === 200);
$base0 = (int)$A->json('/api/display.php')['max_id'];

[$s, $r] = $A->upload([photo('noconsent')], ['name' => 'Asha']);
t('upload without consent is refused (422, code=consent)', $s === 422 && ($r['code'] ?? '') === 'consent', json_encode($r));
[$s, $r] = $A->upload([photo('noname')], $CONSENT);
t('upload without a name is refused for a new visitor', $s === 422 && ($r['code'] ?? '') === 'name');
[$s, $r] = $A->post('/api/upload.php', ['name' => 'Asha'] + $CONSENT);
t('upload without any file is refused', $s === 422 && ($r['code'] ?? '') === 'files');
[$s, $r] = $A->post('/api/upload.php', ['name' => 'Asha'] + $CONSENT, false);
t('upload without CSRF token is refused (403)', $s === 403);
t('nothing was created by the refused requests', count(spots($A, $base0)) === 0);

echo "\nFirst visit: upload -> screen\n";
$t0 = microtime(true);
[$s, $r] = $A->upload([photo('first_a')], ['name' => 'Asha Rao'] + $CONSENT);
t('valid upload accepted (200)', $s === 200 && $r['success'] === true && $r['uploaded'] === 1, json_encode($r));
t('recovery code returned once on first upload', !empty($r['recovery_code']) && preg_match('/^\d+-[A-Z0-9]{8}$/', $r['recovery_code']) === 1);
$code = $r['recovery_code'] ?? '';
$sp = spots($A, $base0);
t('display API shows the new photo immediately (' . round((microtime(true) - $t0) * 1000) . ' ms after upload)', count($sp) === 1 && $sp[0]['name'] === 'Asha Rao' && count($sp[0]['photos']) === 1);
t('first visit is not flagged returning', $sp && $sp[0]['returning'] === false && $sp[0]['photos'][0]['previous'] === false);
$firstUrl = $sp[0]['photos'][0]['url'] ?? '';
[$s, $img] = $A->get($firstUrl);
t('stored image is served and is a JPEG', $s === 200 && substr($img, 0, 3) === "\xFF\xD8\xFF");
t('stored image has no EXIF metadata', strpos($img, 'Exif') === false);
t('stored filename is random (original name not kept)', strpos($firstUrl, 'first_a') === false);
$cookies = file_get_contents($A->jar);
t('identity cookie is HttpOnly and random 64-hex', (bool)preg_match('/#HttpOnly_[^\n]*vps_guest\t[a-f0-9]{64}/', $cookies));

echo "\nReturning visitor (same browser)\n";
$cur = (int)$A->json('/api/display.php')['max_id'];
[$s, $r] = $A->upload([photo('first_b')], []);   // no name, no consent field: already given
t('returning visitor can upload without re-entering name/consent', $s === 200 && $r['uploaded'] === 1, json_encode($r));
t('previous photo is queued after the new one', ($r['previous_queued'] ?? 0) === 1 && $r['returning'] === true);
$sp = spots($A, $cur);
$mine = array_values(array_filter($sp, fn($x) => $x['name'] === 'Asha Rao' && $x['id'] > $cur));  // (API also re-sends the last 15 s; the display de-duplicates by id)
t('spotlight = [new photo, previous photo] and flagged returning', $mine && $mine[0]['returning'] === true && count($mine[0]['photos']) === 2 && $mine[0]['photos'][0]['previous'] === false && $mine[0]['photos'][1]['previous'] === true, json_encode($mine));
$me = $A->json('/api/guest.php');
t('guest API recognises the browser (visit counted, 2 photos)', ($me['known'] ?? false) && $me['name'] === 'Asha Rao' && count($me['photos']) === 2);
[$s, $r] = $A->upload([photo('first_a')], []);
t('same photo twice is rejected as duplicate', $s === 422 && strpos(json_encode($r), 'already uploaded') !== false, json_encode($r));

echo "\nValidation & limits\n";
$B = new Browser($base);
file_put_contents("$tmp/evil.jpg", '<?php system($_GET["c"]); ?>');
[$s, $r] = $B->upload(["$tmp/evil.jpg"], ['name' => 'Mallory'] + $CONSENT);
t('PHP script disguised as .jpg is refused', $s === 422 && $r['success'] === false, json_encode($r));
$bigf = "$tmp/big.png"; $big = imagecreatetruecolor(2200, 2200); for ($i = 0; $i < 300000; $i++) imagesetpixel($big, mt_rand(0, 2199), mt_rand(0, 2199), mt_rand(0, 0xFFFFFF)); imagepng($big, $bigf, 0);
[$s, $r] = $B->upload([$bigf], ['name' => 'Big'] + $CONSENT);
t('file over the size limit (' . round(filesize($bigf) / 1048576, 1) . ' MB) is refused with a clear message', in_array($s, [413, 422]) && (stripos(json_encode($r), 'large') !== false), "$s " . json_encode($r));
$many = []; for ($i = 0; $i < 7; $i++) $many[] = photo("many$i", 200, 200);
[$s, $r] = $B->upload($many, ['name' => 'Many'] + $CONSENT);
t('more than MAX_FILES_PER_UPLOAD files refused', $s === 422 && ($r['code'] ?? '') === 'too_many');
[$s, $r] = $B->upload([photo('mixed_ok'), "$tmp/evil.jpg"], ['name' => 'Mixed'] + $CONSENT);
t('mixed batch: good photo accepted, bad one reported', $s === 200 && $r['uploaded'] === 1 && count($r['errors']) === 1, json_encode($r));
[$s, $r] = $B->upload([photo('tall', 4000, 3000)], ['name' => 'Mixed']);
$u = $B->json('/api/guest.php')['photos'][0]['url'] ?? ''; [, $bytes] = $B->get($u); $dim = @getimagesizefromstring($bytes);
t('4000x3000 photo is downscaled to max edge 1920', $s === 200 && $dim && max($dim[0], $dim[1]) === 1920, json_encode($dim));
[$s, $r] = $B->post('/api/upload.php', ['name' => 'Bot', 'website' => 'http://spam'] + $CONSENT);
t('honeypot field silently ignored (nothing stored)', $s === 200 && ($r['uploaded'] ?? 1) === 0);
[$s, $r] = $B->upload([photo('xss')], ['name' => '<script>alert(1)</script>Eve'] + $CONSENT);
$B2 = new Browser($base); $html = $B2->get('/api/display.php')[1];
t('script tags in names are stripped (no raw < or > stored)', strpos($html, '<script') === false);

echo "\nRecovery on a new device\n";
$C = new Browser($base);
t('new device is not recognised before recovery', ($C->json('/api/guest.php')['known'] ?? true) === false);
[$s, $r] = $C->post('/api/guest.php', ['action' => 'recover', 'code' => '999999-AAAAAAAA']);
t('wrong recovery code refused (404)', $s === 404);
[$s, $r] = $C->post('/api/guest.php', ['action' => 'recover', 'code' => strtolower($code)]);
t('correct code (any case) recovers identity', $s === 200 && $r['name'] === 'Asha Rao');
$me = $C->json('/api/guest.php');
t('recovered browser sees previous photos', ($me['known'] ?? false) && count($me['photos']) === 2);
t('recovering on a 2nd device does NOT log out the 1st device', ($A->json('/api/guest.php')['known'] ?? false) === true);
$D = new Browser($base); $statuses = [];
for ($i = 0; $i < 6; $i++) { [$s] = $D->post('/api/guest.php', ['action' => 'recover', 'code' => "1-ZZZZZZZ$i"]); $statuses[] = $s; }
t('brute force of recovery codes is locked out (429)', in_array(429, $statuses), implode(',', $statuses));
(new PDO('mysql:host=' . getenv('DB_HOST') . ';dbname=' . getenv('DB_NAME'), getenv('DB_USER'), getenv('DB_PASS')))->exec("DELETE FROM login_attempts WHERE scope='guest'");

echo "\nPrivacy: deletion\n";
$meA = $A->json('/api/guest.php'); $pid = $meA['photos'][0]['id']; $purl = $meA['photos'][0]['url'];
$E = new Browser($base); $E->upload([photo('eve_photo')], ['name' => 'Eve'] + $CONSENT);
[$s, $r] = $E->post('/api/guest.php', ['action' => 'delete_photo', 'id' => $pid]);
t("one visitor cannot delete another visitor's photo", empty($r['success']) && $A->get($purl)[0] === 200);
[$s, $r] = $A->post('/api/guest.php', ['action' => 'delete_photo', 'id' => $pid]);
t('visitor can delete own photo; file is gone from disk', $r['success'] === true && $A->get($purl)[0] === 404);
[$s, $r] = $A->post('/api/guest.php', ['action' => 'forget_me']);
t('"forget me" deletes the visitor', $r['success'] === true && ($A->json('/api/guest.php')['known'] ?? true) === false);
t('2nd device is forgotten too, and the recovery code no longer works', ($C->json('/api/guest.php')['known'] ?? true) === false && $C->post('/api/guest.php', ['action' => 'recover', 'code' => $code])[0] === 404);
$amb = $A->json('/api/display.php')['ambient'] ?? [];
t('deleted photos are not in the display rotation', !array_filter($amb, fn($x) => $x['name'] === 'Asha Rao'));

echo "\nConcurrency\n";
$base1 = (int)$A->json('/api/display.php')['max_id'];
$N = 12; $browsers = []; $mh = curl_multi_init(); $handles = [];
for ($i = 0; $i < $N; $i++) {
    $b = new Browser($base); $b->token(); $browsers[$i] = $b;
    $c = $b->postRequest('/api/upload.php', ['name' => "Guest$i", 'consent' => '1', 'photos[0]' => new CURLFile(photo("conc$i", 1200, 900), 'image/jpeg', "c$i.jpg")]);
    curl_multi_add_handle($mh, $c); $handles[$i] = $c;
}
$run = 0; do { curl_multi_exec($mh, $run); curl_multi_select($mh, 0.1); } while ($run > 0);
$ok = 0; $codes = []; foreach ($handles as $i => $c) { $body = json_decode(curl_multi_getcontent($c), true); if (($body['success'] ?? false)) $ok++; $codes[] = curl_getinfo($c, CURLINFO_HTTP_CODE); curl_multi_remove_handle($mh, $c); }
t("$N visitors uploading at the same moment: all succeed", $ok === $N, implode(',', $codes));
$sp = array_values(array_filter(spots($A, $base1), fn($x) => $x['id'] > $base1)); $names = array_map(fn($x) => $x['name'], $sp); sort($names);
t("all $N appear on the display, each exactly once, no duplicates", count($sp) === $N && count(array_unique(array_column($sp, 'id'))) === $N, count($sp) . ' spotlights');
$allFiles = true; foreach ($sp as $x) foreach ($x['photos'] as $p) if ($A->get($p['url'])[0] !== 200) $allFiles = false;
t('every concurrent photo file exists and is served', $allFiles);

$G = new Browser($base); $G->upload([photo('g_seed')], ['name' => 'Gina'] + $CONSENT);
$cap = (int)getenv('GUEST_MAX_PHOTOS'); $mh = curl_multi_init(); $hs = [];
for ($i = 0; $i < 8; $i++) { $c = $G->postRequest('/api/upload.php', ['photos[0]' => new CURLFile(photo("g_par$i", 500, 400), 'image/jpeg', "p$i.jpg")]); curl_multi_add_handle($mh, $c); $hs[] = $c; }
do { curl_multi_exec($mh, $run); curl_multi_select($mh, 0.1); } while ($run > 0);
$live = count($G->json('/api/guest.php')['photos'] ?? []);
t("same visitor, 8 parallel uploads: per-visitor cap ($cap) is never exceeded (live = $live)", $cap > 0 && $live <= $cap && $live >= 1);
$left = glob(__DIR__ . '/../uploads/guests/.*.part'); t('no half-written temp files left behind', count($left) === 0);

if ($rateBase) {
    echo "\nRate limit (server with UPLOADS_PER_HOUR_IP=3)\n";
    $R = new Browser($rateBase); $codes = [];
    for ($i = 0; $i < 5; $i++) { [$s] = $R->upload([photo("rate$i", 300, 300)], ['name' => 'Rate'] + $CONSENT); $codes[] = $s; }
    t('after 3 photos/hour from one IP, uploads get 429', in_array(429, $codes) && $codes[0] === 200, implode(',', $codes));
}

foreach (glob("$tmp/*") as $f) @unlink($f);
echo "\nResult: $pass passed, $fail failed\n"; exit($fail ? 1 : 0);
