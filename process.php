<?php
require_once 'config.php';

ensureDirectory(TWIBBON_PATH);
ensureDirectory(OUTPUT_PATH);

global $allowedImageExt, $allowedImageMime;

function fixImageOrientation($image, $filePath)
{
    if (!function_exists('exif_read_data')) {
        return $image;
    }

    $imageType = @exif_imagetype($filePath);
    if ($imageType !== IMAGETYPE_JPEG) {
        return $image;
    }

    $exif = @exif_read_data($filePath);
    if (!$exif || empty($exif['Orientation'])) {
        return $image;
    }

    switch ((int) $exif['Orientation']) {
        case 2:
            imageflip($image, IMG_FLIP_HORIZONTAL);
            break;
        case 3:
            $image = imagerotate($image, 180, 0);
            break;
        case 4:
            imageflip($image, IMG_FLIP_VERTICAL);
            break;
        case 5:
            $image = imagerotate($image, -90, 0);
            imageflip($image, IMG_FLIP_HORIZONTAL);
            break;
        case 6:
            $image = imagerotate($image, -90, 0);
            break;
        case 7:
            $image = imagerotate($image, 90, 0);
            imageflip($image, IMG_FLIP_HORIZONTAL);
            break;
        case 8:
            $image = imagerotate($image, 90, 0);
            break;
    }

    return $image;
}

$twibbon = activeTwibbonFile();
if (!$twibbon) {
    die('Twibbon aktif tidak ditemukan.');
}

if (!file_exists(FONT_PATH)) {
    die('Font Times New Roman tidak ditemukan di: ' . FONT_PATH);
}

if (!isset($_FILES['photo'])) {
    die('Foto belum dipilih.');
}

$nama = trim($_POST['nama'] ?? '');
$tempat = trim($_POST['tempat_tinggal'] ?? '');

if ($nama === '' || $tempat === '') {
    die('Nama dan tempat tinggal wajib diisi.');
}

$file = $_FILES['photo'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    die('Upload foto gagal.');
}

$tmp = $file['tmp_name'];
$originalName = $file['name'];
$ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

if (!in_array($ext, $allowedImageExt, true)) {
    die('Format foto tidak didukung.');
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $tmp);
finfo_close($finfo);

if (!in_array($mime, $allowedImageMime, true)) {
    die('Mime type foto tidak valid.');
}

$userPhoto = createImageFromFile($tmp);
if (!$userPhoto) {
    die('Gagal membaca foto.');
}

// Samakan orientasi file asli dengan tampilan browser
$userPhoto = fixImageOrientation($userPhoto, $tmp);

// Lebih aman buat PNG yang ada warning profile
$twibbonRaw = @file_get_contents($twibbon);
if ($twibbonRaw === false) {
    imagedestroy($userPhoto);
    die('Gagal membaca file twibbon.');
}

$twibbonImg = @imagecreatefromstring($twibbonRaw);
if (!$twibbonImg) {
    imagedestroy($userPhoto);
    die('Gagal membaca file twibbon.');
}

$srcW = imagesx($userPhoto);
$srcH = imagesy($userPhoto);

$posX = (float) ($_POST['pos_x'] ?? 0);
$posY = (float) ($_POST['pos_y'] ?? 0);
$scale = (float) ($_POST['scale'] ?? 1);
$previewW = (float) ($_POST['preview_w'] ?? 333);
$previewH = (float) ($_POST['preview_h'] ?? 500);

if ($scale <= 0) {
    $scale = 1;
}
if ($previewW <= 0 || $previewH <= 0) {
    $previewW = 333;
    $previewH = 500;
}

// canvas final
$canvas = imagecreatetruecolor(CANVAS_WIDTH, CANVAS_HEIGHT);
imagealphablending($canvas, false);
imagesavealpha($canvas, true);

$transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
imagefill($canvas, 0, 0, $transparent);

// Konversi posisi & ukuran dari preview HTML ke canvas final penuh
$ratioX = CANVAS_WIDTH / $previewW;
$ratioY = CANVAS_HEIGHT / $previewH;

$destXFinal = $posX * $ratioX;
$destYFinal = $posY * $ratioY;
$destWFinal = ($srcW * $scale) * $ratioX;
$destHFinal = ($srcH * $scale) * $ratioY;

// Gambar foto langsung ke canvas utama agar sama seperti preview
imagecopyresampled(
    $canvas,
    $userPhoto,
    (int) round($destXFinal),
    (int) round($destYFinal),
    0,
    0,
    (int) round($destWFinal),
    (int) round($destHFinal),
    $srcW,
    $srcH
);

// tempel twibbon di atas foto
imagealphablending($canvas, true);
imagesavealpha($canvas, true);
imagecopy(
    $canvas,
    $twibbonImg,
    0,
    0,
    0,
    0,
    CANVAS_WIDTH,
    CANVAS_HEIGHT
);

// teks
// warna teks hitam
$black = imagecolorallocate($canvas, 0, 0, 0);
$shadow = imagecolorallocatealpha($canvas, 0, 0, 0, 60);

// geser ke bawah (atur angka ini kalau mau lebih turun lagi)
$nameY = NAME_Y + 40;
$cityY = CITY_Y + 40;

// shadow
imagettftext_center($canvas, NAME_FONT_SIZE, 0, TEXT_CENTER_X + 2, $nameY + 2, $shadow, FONT_PATH, $nama);
// teks utama
imagettftext_center($canvas, NAME_FONT_SIZE, 0, TEXT_CENTER_X, $nameY, $black, FONT_PATH, $nama);

// shadow
imagettftext_center($canvas, CITY_FONT_SIZE, 0, TEXT_CENTER_X + 2, $cityY + 2, $shadow, FONT_PATH, $tempat);
// teks utama
imagettftext_center($canvas, CITY_FONT_SIZE, 0, TEXT_CENTER_X, $cityY, $black, FONT_PATH, $tempat);

$outputName = 'twibbon_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.png';
$outputFile = OUTPUT_PATH . '/' . $outputName;

imagepng($canvas, $outputFile, 6);

imagedestroy($userPhoto);
imagedestroy($twibbonImg);
imagedestroy($canvas);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Hasil Twibbon</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body{font-family:Arial,sans-serif;background:#111;color:#fff;padding:30px}
        .wrap{max-width:900px;margin:auto;background:#1b1b1b;padding:25px;border-radius:18px}
        h1{color:#f5c542;margin-top:0}
        img{max-width:100%;height:auto;border-radius:12px;background:#222}
        a{display:inline-block;margin-top:15px;background:#f5c542;color:#000;text-decoration:none;padding:12px 18px;border-radius:10px;font-weight:bold;margin-right:10px}
    </style>
</head>
<body>
<div class="wrap">
    <h1>Hasil Twibbon</h1>
    <p><strong>Nama:</strong> <?= h($nama) ?></p>
    <p><strong>Tempat Tinggal:</strong> <?= h($tempat) ?></p>

    <img src="assets/outputs/<?= h($outputName) ?>" alt="Hasil Twibbon">

    <div>
        <a href="assets/outputs/<?= h($outputName) ?>" download>Download Hasil</a>
        <a href="index.php">Buat Lagi</a>
    </div>
</div>
</body>
</html>