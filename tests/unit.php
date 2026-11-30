<?php
/**
 * Unit tests (no database, no web server needed):   php tests/unit.php
 * Tiny assert-based runner so the project needs no Composer / PHPUnit.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/images.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/guest_lib.php';

$pass = 0; $fail = 0;
function t(string $name, bool $ok, string $detail = ''): void {
    global $pass, $fail;
    if ($ok) { $pass++; echo "  PASS  $name\n"; } else { $fail++; echo "  FAIL  $name $detail\n"; }
}
$tmp = __DIR__ . '/tmp'; if (!is_dir($tmp)) mkdir($tmp, 0755, true);
function make(string $file, string $type, int $w, int $h): string {
    $im = imagecreatetruecolor($w, $h); imagefill($im, 0, 0, imagecolorallocate($im, 200, 80, 40));
    if ($type === 'png') imagepng($im, $file); elseif ($type === 'gif') imagegif($im, $file); elseif ($type === 'webp') imagewebp($im, $file); else imagejpeg($im, $file, 90);
    imagedestroy($im); return $file;
}

echo "Image validation & normalisation\n";
$r = normalise_image(make("$tmp/a.jpg", 'jpg', 300, 200));
t('valid JPEG accepted', $r['ok'] && $r['width'] === 300 && $r['height'] === 200);
t('output is a real JPEG', $r['ok'] && substr($r['data'], 0, 3) === "\xFF\xD8\xFF");
t('valid PNG accepted and converted to JPEG', ($x = normalise_image(make("$tmp/a.png", 'png', 120, 120)))['ok'] && substr($x['data'], 0, 3) === "\xFF\xD8\xFF");
t('valid GIF accepted', normalise_image(make("$tmp/a.gif", 'gif', 120, 90))['ok']);
t('valid WEBP accepted', normalise_image(make("$tmp/a.webp", 'webp', 120, 90))['ok']);

file_put_contents("$tmp/script.jpg", '<?php echo "pwned"; ?>');
$r = normalise_image("$tmp/script.jpg");
t('PHP script renamed to .jpg is rejected', !$r['ok'], (string)$r['error']);
file_put_contents("$tmp/fake.jpg", "\xFF\xD8\xFF\xE0" . random_bytes(500));
t('JPEG header + random bytes is rejected', !normalise_image("$tmp/fake.jpg")['ok']);
file_put_contents("$tmp/empty.jpg", '');
t('empty file rejected', !normalise_image("$tmp/empty.jpg")['ok']);
t('missing file rejected', !normalise_image("$tmp/nope.jpg")['ok']);
t('tiny image (20x20) rejected', !normalise_image(make("$tmp/tiny.png", 'png', 20, 20))['ok']);

// size limit: noisy image bigger than MAX_UPLOAD_MB
$big = imagecreatetruecolor(2200, 2200);
for ($i = 0; $i < 300000; $i++) imagesetpixel($big, mt_rand(0, 2199), mt_rand(0, 2199), mt_rand(0, 0xFFFFFF));
imagepng($big, "$tmp/big.png", 0); imagedestroy($big);
$sz = filesize("$tmp/big.png");
$r = normalise_image("$tmp/big.png");
t('file larger than MAX_UPLOAD_MB (' . round($sz / 1048576, 1) . ' MB) rejected', $sz > MAX_UPLOAD_MB * 1048576 ? !$r['ok'] : true, (string)$r['error']);

// pixel bomb: small file, huge canvas (palette PNG compresses to a few KB)
$bomb = imagecreate(6000, 5000); imagecolorallocate($bomb, 0, 0, 0); imagepng($bomb, "$tmp/bomb.png", 9); imagedestroy($bomb);
$r = normalise_image("$tmp/bomb.png");
t('decompression bomb (30 MP, ' . round(filesize("$tmp/bomb.png") / 1024) . ' KB file) rejected', !$r['ok'] && MAX_IMAGE_PIXELS < 30000000, (string)$r['error']);

// downscale
$r = normalise_image(make("$tmp/wide.jpg", 'jpg', 3000, 1500));
t('3000x1500 is downscaled to max edge ' . DISPLAY_MAX_EDGE, $r['ok'] && max($r['width'], $r['height']) === DISPLAY_MAX_EDGE && $r['width'] === 2 * $r['height']);

// EXIF: orientation applied, metadata (GPS etc.) removed
$src = file_get_contents(make("$tmp/exif_src.jpg", 'jpg', 200, 100));
$tiff = "MM\x00\x2A\x00\x00\x00\x08" . "\x00\x01" . "\x01\x12\x00\x03\x00\x00\x00\x01\x00\x06\x00\x00" . "\x00\x00\x00\x00";
$app1 = "\xFF\xE1" . pack('n', 2 + 6 + strlen($tiff)) . "Exif\x00\x00" . $tiff;
file_put_contents("$tmp/exif.jpg", substr($src, 0, 2) . $app1 . substr($src, 2));
$r = normalise_image("$tmp/exif.jpg");
t('EXIF orientation 6 rotates 200x100 -> 100x200', $r['ok'] && $r['width'] === 100 && $r['height'] === 200, $r['ok'] ? "{$r['width']}x{$r['height']}" : $r['error']);
t('EXIF block removed from stored image', $r['ok'] && strpos($r['data'], 'Exif') === false);

$a = normalise_image("$tmp/a.jpg"); $b = normalise_image("$tmp/a.jpg");
t('same photo -> same sha256 (used for duplicate detection)', $a['sha256'] === $b['sha256']);

echo "\nName handling\n";
t('name trimmed and spaces collapsed', clean_display_name("  Asha   Rao ") === 'Asha Rao');
t('HTML tags stripped from name', clean_display_name('<script>alert(1)</script>Bob') === 'scriptalert1scriptBob');
t('unicode names kept', clean_display_name('Zoë Müller') === 'Zoë Müller' && clean_display_name('आरव शर्मा') === 'आरव शर्मा');
t('empty name rejected', clean_display_name('   ') === null && clean_display_name('<>') === null);
t('name limited to 60 chars', mb_strlen(clean_display_name(str_repeat('a', 100))) === 60);

echo "\nTokens and recovery codes\n";
$tok = new_guest_token();
t('guest token is 64 hex chars', (bool)preg_match('/^[a-f0-9]{64}$/', $tok));
t('tokens are unique', new_guest_token() !== $tok);
t('token hash is sha256 (not the raw token)', token_hash($tok) === hash('sha256', $tok) && token_hash($tok) !== $tok);
[$code, $hash] = new_recovery_code(1042);
t('recovery code looks like 1042-XXXXXXXX', strlen($code) === 13 && strpos($code, '1042-') === 0 && strspn(substr($code, 5), RECOVERY_ALPHABET) === 8, $code);
t('recovery code verifies (case/space/dash tolerant)', verify_recovery_code(' ' . strtolower($code) . ' ', 1042, $hash));
t('wrong code fails', !verify_recovery_code('1042-AAAAAAAA', 1042, $hash));
t('code for another guest id fails', !verify_recovery_code($code, 7, $hash));
t('parse_recovery_code extracts the id', parse_recovery_code(strtolower($code)) === [1042, substr($code, 5)] && parse_recovery_code('garbage') === null);

echo "\n";
foreach (glob("$tmp/*") as $f) @unlink($f);
echo "Result: $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
