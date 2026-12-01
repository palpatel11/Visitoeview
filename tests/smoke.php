<?php
/** Smoke test of every page: public site, admin panel (incl. forced password change), registered-visitor accounts. php tests/smoke.php http://127.0.0.1:8081 */
$base = rtrim($argv[1] ?? 'http://127.0.0.1:8081', '/'); $tmp = __DIR__ . '/tmp'; if (!is_dir($tmp)) mkdir($tmp);
$pass = 0; $fail = 0;
function t(string $n, bool $ok, string $d = ''): void { global $pass, $fail; if ($ok) { $pass++; echo "  PASS  $n\n"; } else { $fail++; echo "  FAIL  $n  $d\n"; } }
class Br { public $jar; public $base; function __construct($b) { $this->base = $b; $this->jar = tempnam(__DIR__ . '/tmp', 'sj'); }
  function req(string $p, ?array $post = null, array $h = []) { $c = curl_init($this->base . $p); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_FOLLOWLOCATION => 1, CURLOPT_HTTPHEADER => $h]);
    if ($post !== null) { curl_setopt($c, CURLOPT_POST, 1); curl_setopt($c, CURLOPT_POSTFIELDS, $post); }
    $b = (string)curl_exec($c); $s = curl_getinfo($c, CURLINFO_HTTP_CODE); $u = curl_getinfo($c, CURLINFO_EFFECTIVE_URL); curl_close($c); return [$s, $b, $u]; }
  function csrf(string $html): string { preg_match('/name="csrf" value="([a-f0-9]+)"|csrf-token" content="([a-f0-9]+)"/', $html, $m); return $m[1] ?: ($m[2] ?? ''); } }
$clean = fn($b) => !preg_match('/(Warning|Notice|Fatal error|Parse error|Deprecated):/', $b);
$jpg = "$tmp/smoke.jpg"; $im = imagecreatetruecolor(640, 480); imagefill($im, 0, 0, 0x336699); imagejpeg($im, $jpg);

echo "Public site\n";
$V = new Br($base);
[$s, $b] = $V->req('/index.php');
t('home page renders without PHP errors', $s === 200 && $clean($b));
t('home page has hero person, slideshow, gallery, visitor wall, contact, Login/Register', strpos($b, 'Aarav Sharma') !== false && strpos($b, 'id="slider"') !== false && strpos($b, 'id="gallery"') !== false && strpos($b, 'id="visitors"') !== false && strpos($b, 'id="contact"') !== false && strpos($b, 'Login') !== false && strpos($b, 'Register') !== false);
[$s, $j] = $V->req('/api/slides.php'); $d = json_decode($j, true);
t('slides AJAX API returns the active slides as JSON', $s === 200 && count($d['slides']) === 5 && $d['interval'] === 5000);
$tok = $V->csrf($b);
[$s, $j] = $V->req('/api/contact.php', ['name' => 'Tester', 'email' => 'tester@example.com', 'message' => 'Hello from the smoke test'], ["X-CSRF-Token: $tok"]);
t('contact form AJAX saves a message', $s === 200 && json_decode($j, true)['success'] === true, $j);
[$s, $j] = $V->req('/api/contact.php', ['name' => 'Tester', 'email' => 'bad', 'message' => 'x'], ["X-CSRF-Token: $tok"]);
t('contact form rejects an invalid email / rate-limits repeat', in_array($s, [422, 429]));
echo "\nAdmin panel\n";
$A = new Br($base);
[$s, $b] = $A->req('/admin/dashboard.php');
t('admin pages redirect to login when not authenticated', strpos($b, 'Admin Login') !== false);
$t = $A->csrf($b);
[$s, $b, $u] = $A->req('/admin/login.php', ['csrf' => $t, 'username' => 'admin', 'password' => 'wrong']);
t('wrong admin password is refused', strpos($b, 'Invalid username or password') !== false);
[$s, $b] = $A->req('/admin/login.php'); $t = $A->csrf($b);
[$s, $b, $u] = $A->req('/admin/login.php', ['csrf' => $t, 'username' => 'admin', 'password' => 'admin']);
t('default admin/admin login forces the change-password page', strpos($u, 'change-password.php') !== false && strpos($b, 'must change it') !== false);
[$s, $b, $u] = $A->req('/admin/dashboard.php');
t('other admin pages stay blocked until the password is changed', strpos($u, 'change-password.php') !== false);
$t = $A->csrf($b);
[$s, $b] = $A->req('/admin/change-password.php', ['csrf' => $t, 'username' => 'admin', 'current' => 'admin', 'new' => 'admin', 'confirm' => 'admin']);
t('the default password "admin" cannot be kept (refused, still on change page)', (strpos($b, 'at least 8') !== false || strpos($b, 'different') !== false) && strpos($b, 'must change it') !== false);
[$s, $b] = $A->req('/admin/change-password.php'); $t = $A->csrf($b);
[$s, $b, $u] = $A->req('/admin/change-password.php', ['csrf' => $t, 'username' => 'admin', 'current' => 'admin', 'new' => 'N3w-Secret-2026', 'confirm' => 'N3w-Secret-2026']);
t('password changed -> dashboard opens', strpos($u, 'dashboard.php') !== false && strpos($b, 'Total visits') !== false);
foreach (['dashboard', 'hero', 'slides', 'gallery', 'sections', 'settings', 'messages', 'users', 'visitor-photos', 'guest-photos', 'change-password'] as $pg) {
    [$s, $b] = $A->req("/admin/$pg.php"); t("admin/$pg.php renders without PHP errors", $s === 200 && $clean($b) && strlen($b) > 500, "status $s");
}
[$s, $b] = $A->req('/admin/settings.php'); $t = $A->csrf($b);
[$s, $b] = $A->req('/admin/settings.php', ['csrf' => $t, 'site_title' => 'Smoke Title', 'display_seconds' => '10', 'display_previous_max' => '3', 'guest_retention_days' => '14', 'slide_interval' => '4000', 'primary_color' => '#aa3300', 'allow_registration' => '1', 'visitor_auto_approve' => '0', 'visitor_max_photos' => '10', 'consent_text' => 'I agree that my photos are shown publicly on the screen for the event.']);
t('admin can save settings (display duration, retention, consent text)', strpos($b, 'Settings saved') !== false);
[$s, $j] = $A->req('/api/display.php'); t('display duration setting reaches the display API', json_decode($j, true)['duration'] === 10);
[$s, $b] = $A->req('/admin/hero.php'); $t = $A->csrf($b);
[$s, $b] = $A->req('/admin/hero.php', ['csrf' => $t, 'person_name' => 'Smoke Person', 'designation' => 'Tester', 'tagline' => 't', 'short_bio' => 'b', 'button_text' => 'Go', 'button_link' => '#gallery']);
t('admin can edit the hero section', strpos($b, 'Hero section updated') !== false && strpos($V->req('/index.php')[1], 'Smoke Person') !== false);

echo "\nRegistered visitor accounts (optional role)\n";
$U = new Br($base);
[$s, $b] = $U->req('/user/register.php'); $t = $U->csrf($b);
[$s, $b, $u] = $U->req('/user/register.php', ['csrf' => $t, 'full_name' => 'Smoke User', 'email' => 'smoke' . time() . '@example.com', 'password' => 'password123', 'confirm' => 'password123']);
t('visitor can register and lands on My Photos', strpos($u, 'user/dashboard.php') !== false && $clean($b));
[$s, $b] = $U->req('/user/dashboard.php'); $t = $U->csrf($b);
[$s, $b] = $U->req('/user/dashboard.php', ['csrf' => $t, 'do' => 'upload', 'title' => 'Smoke photo', 'caption' => 'c', 'images[0]' => new CURLFile($jpg, 'image/jpeg', 'smoke.jpg')]);
t('visitor can upload a photo (pending approval)', strpos($b, 'Pending') !== false && $clean($b));
[$s, $b] = $A->req('/admin/visitor-photos.php?status=pending'); preg_match('/data-action="approve_photo" data-id="(\d+)"/', $b, $m);
t('admin sees the pending visitor photo', !empty($m[1]));
$t = $A->csrf($A->req('/admin/dashboard.php')[1]);
[$s, $j] = $A->req('/admin/ajax.php', ['action' => 'approve_photo', 'id' => $m[1] ?? 0], ["X-CSRF-Token: $t"]);
t('admin approves it via AJAX', json_decode($j, true)['success'] === true);
t('approved visitor photo appears on the public home page', strpos($V->req('/index.php')[1], 'Smoke photo') !== false);
[$s, $b] = $U->req('/user/logout.php'); [$s, $b, $u] = $U->req('/user/dashboard.php');
t('visitor logout works and protects the dashboard', strpos($u, 'login.php') !== false);
[$s, $b] = $U->req('/admin/dashboard.php'); t('a visitor session cannot open the admin panel', strpos($b, 'Admin Login') !== false);

foreach (glob("$tmp/*") as $f) @unlink($f);
echo "\nResult: $pass passed, $fail failed\n"; exit($fail ? 1 : 0);
