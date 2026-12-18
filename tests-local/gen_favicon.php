<?php
declare(strict_types=1);

$imgDir = __DIR__ . '/../assets/img';
if (!is_dir($imgDir)) { mkdir($imgDir, 0755, true); }

$purple = [109, 40, 217];
$emerald = [16, 185, 129];
$white = [255, 255, 255];

function drawJimsLogo(int $size, string $path, array $purple, array $emerald, array $white): void
{
    $img = imagecreatetruecolor($size, $size);
    imagesavealpha($img, true);
    $bg = imagecolorallocatealpha($img, 0, 0, 0, 127);
    imagefill($img, 0, 0, $bg);

    $p = imagecolorallocate($img, $purple[0], $purple[1], $purple[2]);
    $e = imagecolorallocate($img, $emerald[0], $emerald[1], $emerald[2]);
    $w = imagecolorallocate($img, $white[0], $white[1], $white[2]);

    $r = (int) round($size * 16 / 64);
    imagefilledrectangle($img, $r, 0, $size - $r, $size, $p);
    imagefilledrectangle($img, 0, $r, $size, $size - $r, $p);
    imagefilledellipse($img, $r, $r, $r * 2, $r * 2, $p);
    imagefilledellipse($img, $size - $r, $r, $r * 2, $r * 2, $p);
    imagefilledellipse($img, $r, $size - $r, $r * 2, $r * 2, $p);
    imagefilledellipse($img, $size - $r, $size - $r, $r * 2, $r * 2, $p);

    $s = $size / 64;

    // Emerald accent block
    imagefilledrectangle($img, (int) round(17 * $s), (int) round(13 * $s), (int) round(25 * $s), (int) round(21 * $s), $e);

    // Bold J monogram
    imagesetthickness($img, max(2, (int) round(8 * $s)));
    imageline($img, (int) round(33 * $s), (int) round(17 * $s), (int) round(42.5 * $s), (int) round(17 * $s), $w);
    imageline($img, (int) round(42.5 * $s), (int) round(17 * $s), (int) round(42.5 * $s), (int) round(37 * $s), $w);
    imagearc($img, (int) round(32.5 * $s), (int) round(37 * $s), (int) round(20 * $s), (int) round(20 * $s), 0, 180, $w);

    imagepng($img, $path);
    imagedestroy($img);
}

drawJimsLogo(64, $imgDir . '/favicon-64.png', $purple, $emerald, $white);
drawJimsLogo(32, $imgDir . '/favicon-32.png', $purple, $emerald, $white);
drawJimsLogo(16, $imgDir . '/favicon-16.png', $purple, $emerald, $white);

echo "Generated: favicon-64.png, favicon-32.png, favicon-16.png\n";
