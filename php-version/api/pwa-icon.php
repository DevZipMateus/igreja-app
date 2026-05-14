<?php
require_once __DIR__ . '/../includes/functions.php';

$valid_sizes = [72, 96, 128, 144, 152, 192, 384, 512];
$size        = (int)($_GET['size']     ?? 192);
$maskable    = (bool)($_GET['maskable'] ?? false);

if (!in_array($size, $valid_sizes, true)) $size = 192;

header('Content-Type: image/png');
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');

if (!function_exists('imagecreatetruecolor')) {
    // GD unavailable — serve a 1×1 transparent PNG
    echo base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    exit;
}

$tema    = get_tema();
$primary = $tema['primary_color'] ?? '#166534';
$logo    = $tema['logo_url']      ?? '';

// Parse hex color
$r = hexdec(substr(ltrim($primary, '#'), 0, 2));
$g = hexdec(substr(ltrim($primary, '#'), 2, 2));
$b = hexdec(substr(ltrim($primary, '#'), 4, 2));

$img = imagecreatetruecolor($size, $size);
imagealphablending($img, true);
imagesavealpha($img, true);

$bg = imagecolorallocate($img, $r, $g, $b);
imagefill($img, 0, 0, $bg);

// Maskable icons need a 20% safe zone on each side (logo fits in 60% center)
$padding  = $maskable ? (int)($size * 0.20) : (int)($size * 0.10);
$logo_dim = $size - ($padding * 2);

$drawn = false;

if ($logo && preg_match('/^data:image\/(jpeg|jpg|png|webp|gif);base64,/i', $logo)) {
    $raw = preg_replace('/^data:image\/[a-z]+;base64,/i', '', $logo);
    $bin = base64_decode($raw, true);
    if ($bin) {
        $src = @imagecreatefromstring($bin);
        if ($src) {
            $sw = imagesx($src);
            $sh = imagesy($src);
            imagecopyresampled($img, $src, $padding, $padding, 0, 0, $logo_dim, $logo_dim, $sw, $sh);
            imagedestroy($src);
            $drawn = true;
        }
    }
}

if (!$drawn) {
    // Draw a simple church cross as fallback
    $white = imagecolorallocate($img, 255, 255, 255);
    $cw    = (int)($logo_dim * 0.18);  // cross arm thickness
    $cx    = $padding + (int)($logo_dim / 2);
    $cy    = $padding + (int)($logo_dim / 2);
    $arm   = (int)($logo_dim * 0.38);
    // Vertical bar
    imagefilledrectangle($img, $cx - (int)($cw / 2), $cy - $arm, $cx + (int)($cw / 2), $cy + $arm, $white);
    // Horizontal bar (upper third)
    $hbar_y = $cy - (int)($arm * 0.30);
    imagefilledrectangle($img, $cx - $arm, $hbar_y - (int)($cw / 2), $cx + $arm, $hbar_y + (int)($cw / 2), $white);
}

imagepng($img);
imagedestroy($img);
