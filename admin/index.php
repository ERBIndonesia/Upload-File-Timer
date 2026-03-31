<?php
require_once '../config.php';

ensureDirectory(TWIBBON_PATH);
ensureDirectory(OUTPUT_PATH);

$files = [];
$items = scandir(TWIBBON_PATH);

foreach ($items as $item) {
    if ($item === '.' || $item === '..' || $item === 'active.txt') continue;
    $full = TWIBBON_PATH . '/' . $item;
    if (is_file($full)) {
        $files[] = $item;
    }
}

$current = activeTwibbonFile();
$currentName = $current ? basename($current) : 'Belum ada';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Upload Twibbon</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body{font-family:Arial,sans-serif;background:#111;color:#fff;padding:30px}
        .wrap{max-width:900px;margin:auto;background:#1b1b1b;padding:25px;border-radius:18px}
        h1{color:#f5c542;margin-top:0}
        .box{background:#222;padding:15px;border-radius:12px;margin-bottom:20px}
        input[type=file], button, select{padding:12px;border-radius:10px;border:none}
        button{background:#f5c542;font-weight:bold;cursor:pointer}
        a{color:#f5c542}
        ul{padding-left:20px}
    </style>
</head>
<body>
<div class="wrap">
    <h1>Admin - Upload Twibbon</h1>

    <div class="box">
        <p><strong>Ukuran twibbon wajib:</strong> 2000 x 3000 px</p>
        <p><strong>Format:</strong> PNG transparan</p>
        <p><strong>Twibbon aktif saat ini:</strong> <?= h($currentName) ?></p>
    </div>

    <form action="upload_twibbon.php" method="post" enctype="multipart/form-data">
        <p><input type="file" name="twibbon" accept=".png,image/png" required></p>
        <p><button type="submit">Upload Twibbon</button></p>
    </form>

    <hr style="border-color:#333">

    <h3>Daftar Twibbon</h3>

    <?php if (!$files): ?>
        <p>Belum ada twibbon.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($files as $file): ?>
                <li><?= h($file) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <p><a href="../index.php">Buka halaman user</a></p>
</div>
</body>
</html>