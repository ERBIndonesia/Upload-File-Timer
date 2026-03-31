<?php
require_once '../config.php';

ensureDirectory(TWIBBON_PATH);
ensureDirectory(OUTPUT_PATH);

if (!isset($_FILES['twibbon'])) {
    die('File twibbon tidak ditemukan.');
}

$file = $_FILES['twibbon'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    die('Upload twibbon gagal.');
}

$tmp = $file['tmp_name'];
$name = $file['name'];
$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

if ($ext !== 'png') {
    die('Twibbon harus format PNG.');
}

$info = getimagesize($tmp);
if (!$info) {
    die('File bukan gambar valid.');
}

$mime = $info['mime'] ?? '';
$width = $info[0] ?? 0;
$height = $info[1] ?? 0;

if ($mime !== 'image/png') {
    die('Twibbon harus image/png.');
}

if ($width !== CANVAS_WIDTH || $height !== CANVAS_HEIGHT) {
    die('Ukuran twibbon harus tepat 2000 x 3000 px.');
}

$newName = 'twibbon_' . date('Ymd_His') . '.png';
$dest = TWIBBON_PATH . '/' . $newName;

if (!move_uploaded_file($tmp, $dest)) {
    die('Gagal menyimpan twibbon.');
}

setActiveTwibbon($newName);

header('Location: index.php');
exit;