<?php
date_default_timezone_set('Asia/Jakarta');

define('BASE_PATH', __DIR__);
define('TWIBBON_PATH', BASE_PATH . '/assets/twibbons');
define('OUTPUT_PATH', BASE_PATH . '/assets/outputs');
define('FONT_PATH', 'C:/Windows/Fonts/times.ttf'); // Times New Roman

define('CANVAS_WIDTH', 2000);
define('CANVAS_HEIGHT', 3000);

// Foto di tengah 1000x1500
define('PHOTO_WIDTH', 1000);
define('PHOTO_HEIGHT', 1500);
define('PHOTO_X', 500);
define('PHOTO_Y', 750);

// Teks
define('TEXT_CENTER_X', 1000);
define('NAME_Y', 2328);
define('CITY_Y', 2430);
define('NAME_FONT_SIZE', 74);
define('CITY_FONT_SIZE', 42);

// warna default teks
define('TEXT_R', 255);
define('TEXT_G', 255);
define('TEXT_B', 255);

$allowedImageExt = ['jpg', 'jpeg', 'png', 'webp'];
$allowedImageMime = ['image/jpeg', 'image/png', 'image/webp'];

function ensureDirectory(string $path): void
{
    if (!is_dir($path)) {
        mkdir($path, 0777, true);
    }
}

function h(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function activeTwibbonFile(): ?string
{
    $activeFile = TWIBBON_PATH . '/active.txt';
    if (!file_exists($activeFile)) {
        return null;
    }

    $filename = trim((string) file_get_contents($activeFile));
    $fullPath = TWIBBON_PATH . '/' . $filename;

    return is_file($fullPath) ? $fullPath : null;
}

function setActiveTwibbon(string $filename): void
{
    file_put_contents(TWIBBON_PATH . '/active.txt', $filename);
}

function createImageFromFile(string $path)
{
    $info = getimagesize($path);
    if (!$info) {
        return false;
    }

    $mime = $info['mime'] ?? '';

    return match ($mime) {
        'image/jpeg' => imagecreatefromjpeg($path),
        'image/png'  => imagecreatefrompng($path),
        'image/webp' => imagecreatefromwebp($path),
        default      => false,
    };
}

function fitCropImage($srcImage, int $targetWidth, int $targetHeight)
{
    $srcWidth = imagesx($srcImage);
    $srcHeight = imagesy($srcImage);

    $srcRatio = $srcWidth / $srcHeight;
    $targetRatio = $targetWidth / $targetHeight;

    if ($srcRatio > $targetRatio) {
        $newHeight = $srcHeight;
        $newWidth = (int) round($srcHeight * $targetRatio);
        $srcX = (int) round(($srcWidth - $newWidth) / 2);
        $srcY = 0;
    } else {
        $newWidth = $srcWidth;
        $newHeight = (int) round($srcWidth / $targetRatio);
        $srcX = 0;
        $srcY = (int) round(($srcHeight - $newHeight) / 2);
    }

    $dest = imagecreatetruecolor($targetWidth, $targetHeight);
    imagealphablending($dest, true);
    imagesavealpha($dest, true);

    imagecopyresampled(
        $dest,
        $srcImage,
        0, 0,
        $srcX, $srcY,
        $targetWidth, $targetHeight,
        $newWidth, $newHeight
    );

    return $dest;
}

function imagettftext_center($image, int $fontSize, float $angle, int $centerX, int $baselineY, int $color, string $fontFile, string $text): void
{
    $bbox = imagettfbbox($fontSize, $angle, $fontFile, $text);
    $textWidth = $bbox[2] - $bbox[0];
    $x = (int) round($centerX - ($textWidth / 2));
    imagettftext($image, $fontSize, $angle, $x, $baselineY, $color, $fontFile, $text);
}