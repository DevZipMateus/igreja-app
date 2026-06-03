<?php
require_once __DIR__ . '/../includes/functions.php';

$valid_sizes = [72, 96, 128, 144, 152, 192, 384, 512];
$size        = (int)($_GET['size']     ?? 192);
$maskable    = (bool)($_GET['maskable'] ?? false);

if (!in_array($size, $valid_sizes, true)) $size = 192;

// Cache directory (fora do webroot não é necessário — fica em /cache/ public)
$cache_dir  = __DIR__ . '/../cache';
$cache_file = $cache_dir . '/icon-' . $size . ($maskable ? '-maskable' : '') . '.png';

// Serve arquivo cacheado se existir e tiver menos de 24h
if (file_exists($cache_file) && (time() - filemtime($cache_file)) < 86400) {
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=86400');
    readfile($cache_file);
    exit;
}

header('Content-Type: image/png');
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');

if (!function_exists('imagecreatetruecolor')) {
    echo base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    exit;
}

$tema    = get_tema();
$primary = $tema['primary_color'] ?? '#166534';
$logo    = $tema['logo_url']      ?? '';

// Parse hex color
$hex = ltrim($primary, '#');
if (strlen($hex) === 3) $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
$r = hexdec(substr($hex, 0, 2));
$g = hexdec(substr($hex, 2, 2));
$b = hexdec(substr($hex, 4, 2));

$img = imagecreatetruecolor($size, $size);
imagealphablending($img, true);
imagesavealpha($img, true);

$bg = imagecolorallocate($img, 255, 255, 255);
imagefill($img, 0, 0, $bg);

$padding  = $maskable ? (int)($size * 0.20) : (int)($size * 0.10);
$logo_dim = $size - ($padding * 2);
$drawn    = false;

if ($logo && preg_match('/^data:image\/(jpeg|jpg|png|webp|gif);base64,/i', $logo)) {
    $raw = preg_replace('/^data:image\/[a-z]+;base64,/i', '', $logo);
    $bin = base64_decode($raw, true);
    if ($bin) {
        $src = @imagecreatefromstring($bin);
        if ($src) {
            $sw = imagesx($src);
            $sh = imagesy($src);
            $ratio = min($logo_dim / $sw, $logo_dim / $sh);
            $dw = (int)round($sw * $ratio);
            $dh = (int)round($sh * $ratio);
            $dx = $padding + (int)(($logo_dim - $dw) / 2);
            $dy = $padding + (int)(($logo_dim - $dh) / 2);
            imagecopyresampled($img, $src, $dx, $dy, 0, 0, $dw, $dh, $sw, $sh);
            imagedestroy($src);
            $drawn = true;
        }
    }
}

if (!$drawn) {
    $white = imagecolorallocate($img, 255, 255, 255);
    $cw    = (int)($logo_dim * 0.18);
    $cx    = $padding + (int)($logo_dim / 2);
    $cy    = $padding + (int)($logo_dim / 2);
    $arm   = (int)($logo_dim * 0.38);
    imagefilledrectangle($img, $cx - (int)($cw/2), $cy - $arm, $cx + (int)($cw/2), $cy + $arm, $white);
    $hbar_y = $cy - (int)($arm * 0.30);
    imagefilledrectangle($img, $cx - $arm, $hbar_y - (int)($cw/2), $cx + $arm, $hbar_y + (int)($cw/2), $white);
}

// Salva no cache e envia
if (!is_dir($cache_dir)) mkdir($cache_dir, 0755, true);
ob_start();
imagepng($img);
$png = ob_get_clean();
imagedestroy($img);

file_put_contents($cache_file, $png);
echo $png;
