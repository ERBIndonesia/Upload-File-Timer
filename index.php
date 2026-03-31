<?php
require_once 'config.php';

ensureDirectory(TWIBBON_PATH);
ensureDirectory(OUTPUT_PATH);

$active = activeTwibbonFile();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Twibbon Maker</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body{font-family:Arial,sans-serif;background:#111;color:#fff;padding:30px}
        .wrap{max-width:1100px;margin:auto;background:#1b1b1b;padding:25px;border-radius:18px}
        h1{color:#f5c542;margin-top:0}
        .box{background:#222;padding:15px;border-radius:12px;margin-bottom:20px}
        input[type=file], input[type=text], input[type=range], button{
            width:100%;padding:14px;border:none;border-radius:10px;box-sizing:border-box;margin-bottom:14px
        }
        button{background:#f5c542;color:#000;font-weight:bold;cursor:pointer}
        a{color:#f5c542}
        .warn{color:#ff8a8a}
        .grid{
            display:grid;
            grid-template-columns: 380px 1fr;
            gap:24px;
            align-items:start;
        }
        .preview-shell{
            background:#0f0f0f;
            padding:16px;
            border-radius:16px;
        }
        .preview-box{
            position:relative;
            width:333px;
            height:500px;
            margin:auto;
            overflow:hidden;
            background:#000;
            border-radius:28px;
            touch-action:none;
            cursor:grab;
        }
        .preview-box.dragging{
            cursor:grabbing;
        }
        #previewImage{
            position:absolute;
            top:0;
            left:0;
            transform-origin:top left;
            user-select:none;
            -webkit-user-drag:none;
            max-width:none;
            display:none;
        }
        .twibbon-overlay{
            position:absolute;
            inset:0;
            width:100%;
            height:100%;
            object-fit:cover;
            pointer-events:none;
            z-index:5;
            border-radius:28px;
        }
        .small{
            color:#bbb;
            font-size:14px;
            line-height:1.5;
        }
        .controls{
            background:#222;
            padding:16px;
            border-radius:12px;
        }
        .row{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:12px;
        }
        @media (max-width:900px){
            .grid{grid-template-columns:1fr}
            .preview-box{width:266px;height:400px}
        }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Twibbon Maker</h1>

    <?php if (!$active): ?>
        <div class="box">
            <p class="warn">Belum ada twibbon aktif. Upload dulu lewat halaman admin.</p>
            <p><a href="admin/">Masuk ke admin</a></p>
        </div>
    <?php else: ?>
        <div class="box">
            <p><strong>Ukuran hasil:</strong> 2000 x 3000 px</p>
            <p><strong>Area foto:</strong> tengah 1000 x 1500 px</p>
            <p><strong>Twibbon aktif:</strong> <?= h(basename($active)) ?></p>
        </div>

        <form action="process.php" method="post" enctype="multipart/form-data" id="twibbonForm">
            <div class="grid">
                <div class="preview-shell">
                    <div class="preview-box" id="previewBox">
                        <img id="previewImage" alt="Preview Foto">
                        <img class="twibbon-overlay" src="assets/twibbons/<?= h(basename($active)) ?>" alt="Twibbon Overlay">
                    </div>
                    <p class="small" style="margin-top:14px;">
                        Geser foto untuk atur posisi. Pakai slider untuk zoom.
                    </p>
                </div>

                <div>
                    <input type="file" name="photo" id="photoInput" accept=".jpg,.jpeg,.png,.webp,image/*" required>

                    <div class="row">
                        <input type="text" name="nama" placeholder="Masukkan nama" maxlength="50" required>
                        <input type="text" name="tempat_tinggal" placeholder="Masukkan tempat tinggal" maxlength="50" required>
                    </div>

                    <div class="controls">
                        <label for="zoomRange"><strong>Zoom Foto</strong></label>
                        <input type="range" id="zoomRange" min="0.2" max="3" step="0.01" value="1">

                        <input type="hidden" name="pos_x" id="pos_x" value="0">
                        <input type="hidden" name="pos_y" id="pos_y" value="0">
                        <input type="hidden" name="scale" id="scale" value="1">
                        <input type="hidden" name="preview_w" id="preview_w" value="333">
                        <input type="hidden" name="preview_h" id="preview_h" value="500">

                        <button type="submit">Generate Twibbon</button>
                    </div>

                    <p><a href="admin/">Halaman admin</a></p>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<script>
const photoInput = document.getElementById('photoInput');
const previewImage = document.getElementById('previewImage');
const previewBox = document.getElementById('previewBox');
const zoomRange = document.getElementById('zoomRange');

const posXInput = document.getElementById('pos_x');
const posYInput = document.getElementById('pos_y');
const scaleInput = document.getElementById('scale');
const previewWInput = document.getElementById('preview_w');
const previewHInput = document.getElementById('preview_h');

let imgLoaded = false;
let imgNaturalWidth = 0;
let imgNaturalHeight = 0;

let scale = 1;
let posX = 0;
let posY = 0;

let isDragging = false;
let startX = 0;
let startY = 0;
let startPosX = 0;
let startPosY = 0;

function getPreviewSize() {
    return {
        w: previewBox.clientWidth,
        h: previewBox.clientHeight
    };
}

function updateHidden() {
    posXInput.value = posX;
    posYInput.value = posY;
    scaleInput.value = scale;

    const size = getPreviewSize();
    previewWInput.value = size.w;
    previewHInput.value = size.h;
}

function renderImage() {
    if (!imgLoaded) return;

    previewImage.style.display = 'block';
    previewImage.style.transform = `translate(${posX}px, ${posY}px) scale(${scale})`;
    updateHidden();
}

function setInitialFit() {
    if (!imgLoaded) return;

    const size = getPreviewSize();
    const boxRatio = size.w / size.h;
    const imgRatio = imgNaturalWidth / imgNaturalHeight;

    let baseScale;
    if (imgRatio > boxRatio) {
        baseScale = size.h / imgNaturalHeight;
    } else {
        baseScale = size.w / imgNaturalWidth;
    }

    scale = baseScale;
    zoomRange.value = scale;

    const displayW = imgNaturalWidth * scale;
    const displayH = imgNaturalHeight * scale;

    posX = (size.w - displayW) / 2;
    posY = (size.h - displayH) / 2;

    renderImage();
}

photoInput?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function(evt) {
        previewImage.onload = function() {
            imgLoaded = true;
            imgNaturalWidth = previewImage.naturalWidth;
            imgNaturalHeight = previewImage.naturalHeight;
            setInitialFit();
        };
        previewImage.src = evt.target.result;
    };
    reader.readAsDataURL(file);
});

zoomRange?.addEventListener('input', function() {
    if (!imgLoaded) return;

    const oldScale = scale;
    const newScale = parseFloat(this.value);

    const size = getPreviewSize();
    const centerX = size.w / 2;
    const centerY = size.h / 2;

    const imagePointX = (centerX - posX) / oldScale;
    const imagePointY = (centerY - posY) / oldScale;

    scale = newScale;
    posX = centerX - (imagePointX * scale);
    posY = centerY - (imagePointY * scale);

    renderImage();
});

previewBox?.addEventListener('mousedown', function(e) {
    if (!imgLoaded) return;
    isDragging = true;
    previewBox.classList.add('dragging');
    startX = e.clientX;
    startY = e.clientY;
    startPosX = posX;
    startPosY = posY;
});

window.addEventListener('mousemove', function(e) {
    if (!isDragging) return;
    posX = startPosX + (e.clientX - startX);
    posY = startPosY + (e.clientY - startY);
    renderImage();
});

window.addEventListener('mouseup', function() {
    isDragging = false;
    previewBox.classList.remove('dragging');
});

previewBox?.addEventListener('touchstart', function(e) {
    if (!imgLoaded) return;
    const t = e.touches[0];
    isDragging = true;
    startX = t.clientX;
    startY = t.clientY;
    startPosX = posX;
    startPosY = posY;
}, {passive:true});

window.addEventListener('touchmove', function(e) {
    if (!isDragging) return;
    const t = e.touches[0];
    posX = startPosX + (t.clientX - startX);
    posY = startPosY + (t.clientY - startY);
    renderImage();
}, {passive:true});

window.addEventListener('touchend', function() {
    isDragging = false;
});

window.addEventListener('resize', function() {
    if (!imgLoaded) return;
    renderImage();
});
</script>
</body>
</html>