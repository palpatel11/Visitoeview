<?php
/**
 * Photo validation + normalisation for the live slideshow.
 *
 * Every upload is DECODED and RE-ENCODED as JPEG with GD. That gives us, for free:
 *   - proof that the file really is an image (not a script renamed to .jpg)
 *   - removal of EXIF metadata (GPS location, camera serial, ...) = privacy
 *   - a bounded size (max edge DISPLAY_MAX_EDGE) so the TV never loads a 20 MB file
 */

const ALLOWED_IMAGE_MIME = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

function memory_limit_bytes(): int {
    $v = trim((string)ini_get('memory_limit'));
    if ($v === '' || $v === '-1') return PHP_INT_MAX;
    $n = (int)$v;
    switch (strtolower(substr($v, -1))) { case 'g': $n *= 1024; case 'm': $n *= 1024; case 'k': $n *= 1024; }
    return $n;
}

/**
 * @return array{ok:bool,error:?string,data?:string,width?:int,height?:int,sha256?:string,bytes?:int}
 */
function normalise_image(string $path): array {
    $fail = fn(string $m) => ['ok' => false, 'error' => $m];

    if (!is_file($path)) return $fail('No file received.');
    $size = filesize($path);
    if ($size === 0) return $fail('The file is empty.');
    $maxBytes = (int)(MAX_UPLOAD_MB * 1024 * 1024);
    if ($size > $maxBytes) return $fail('The file is too large (maximum ' . rtrim(rtrim(number_format(MAX_UPLOAD_MB, 1), '0'), '.') . ' MB).');

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    if (!in_array($mime, ALLOWED_IMAGE_MIME, true)) return $fail('Only JPG, PNG, WEBP or GIF photos are allowed.');

    $info = @getimagesize($path);
    if (!$info || empty($info[0]) || empty($info[1])) return $fail('This file is not a valid image.');
    [$w, $h] = $info;
    if ($w < 50 || $h < 50) return $fail('The image is too small (minimum 50x50 pixels).');
    if ($w * $h > MAX_IMAGE_PIXELS) return $fail('The image has too many pixels (maximum ' . round(MAX_IMAGE_PIXELS / 1e6) . ' megapixels).');

    // A decoded bitmap needs ~5 bytes/pixel in GD; refuse instead of crashing the request.
    if ($w * $h * 5 > memory_limit_bytes() - memory_get_usage() - 8 * 1024 * 1024) {
        @ini_set('memory_limit', '512M');
        if ($w * $h * 5 > memory_limit_bytes() - memory_get_usage() - 8 * 1024 * 1024) return $fail('The image is too large to process. Please send a smaller photo.');
    }

    $img = @imagecreatefromstring((string)file_get_contents($path));
    if (!$img) return $fail('This image is damaged and could not be read.');

    // Apply EXIF orientation BEFORE the metadata is dropped, otherwise phone photos appear sideways.
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($path);
        $o = (int)($exif['Orientation'] ?? 1);
        $angle = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($angle) { $rot = imagerotate($img, $angle, 0); if ($rot) { imagedestroy($img); $img = $rot; } }
    }

    $w = imagesx($img); $h = imagesy($img);
    $scale = min(1, DISPLAY_MAX_EDGE / max($w, $h));
    $nw = max(1, (int)round($w * $scale)); $nh = max(1, (int)round($h * $scale));

    // New canvas: flattens transparency onto white and guarantees a clean truecolor JPEG.
    $out = imagecreatetruecolor($nw, $nh);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
    imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imagedestroy($img);

    ob_start(); imagejpeg($out, null, 85); $data = (string)ob_get_clean();
    imagedestroy($out);
    if ($data === '') return $fail('The image could not be converted.');

    return ['ok' => true, 'error' => null, 'data' => $data, 'width' => $nw, 'height' => $nh, 'sha256' => hash('sha256', $data), 'bytes' => strlen($data)];
}

/**
 * Write bytes to uploads/<folder>/ atomically (temp file + rename) so a display screen
 * never requests a half-written file. Returns relative path or null.
 */
function store_image_bytes(string $data, string $folder): ?string {
    $folder = preg_replace('/[^a-z]/', '', $folder);
    $dir = UPLOAD_DIR . '/' . $folder;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return null;
    $name = date('Ymd') . '_' . bin2hex(random_bytes(10)) . '.jpg';
    $tmp = $dir . '/.' . $name . '.part';
    if (file_put_contents($tmp, $data, LOCK_EX) === false) return null;
    if (!@rename($tmp, $dir . '/' . $name)) { @unlink($tmp); return null; }
    return 'uploads/' . $folder . '/' . $name;
}
