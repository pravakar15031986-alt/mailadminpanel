<?php
// avatar.php

// ---------------- NAME ----------------
$name = $_GET['name'] ?? '';
$name = trim(urldecode($name));
$name = preg_replace('/\s+/', ' ', $name);

// ---------------- SIZE ----------------
$size = isset($_GET['size']) && (int)$_GET['size'] > 0
    ? (int)$_GET['size']
    : 128;

// ---------------- COLORS ----------------
$bg = (isset($_GET['background']) && preg_match('/^[a-f0-9]{6}$/i', $_GET['background']))
    ? '#' . $_GET['background']
    : '#cccccc';

$color = (isset($_GET['color']) && preg_match('/^[a-f0-9]{6}$/i', $_GET['color']))
    ? '#' . $_GET['color']
    : '#ffffff';

// ---------------- INITIALS (SAFE) ----------------
$initials = '?';

if ($name !== '' && $name !== '+') {
    $words = preg_split('/\s+/', $name);
    $letters = [];

    foreach ($words as $w) {
        $w = trim($w);
        if ($w === '') continue;

        // SAFE: no string offset access
        $letters[] = strtoupper(mb_substr($w, 0, 1, 'UTF-8'));

        if (count($letters) === 2) break;
    }

    if (!empty($letters)) {
        $initials = implode('', $letters);
    }
}

// ---------------- IMAGE ----------------
$image = imagecreatetruecolor($size, $size);

list($br, $bgc, $bb) = sscanf($bg, "#%02x%02x%02x");
list($fr, $fgc, $fb) = sscanf($color, "#%02x%02x%02x");

$background = imagecolorallocate($image, $br, $bgc, $bb);
$foreground = imagecolorallocate($image, $fr, $fgc, $fb);

imagefill($image, 0, 0, $background);

// ---------------- FONT ----------------
$fontSize = $size * 0.45;
$fontFile = __DIR__ . '/fonts/OpenSans-Bold.ttf';

$textBox = imagettfbbox($fontSize, 0, $fontFile, $initials);
$textWidth  = abs($textBox[4] - $textBox[0]);
$textHeight = abs($textBox[5] - $textBox[1]);

$x = ($size - $textWidth) / 2;
$y = ($size + $textHeight) / 2;

// ---------------- DRAW ----------------
imagettftext($image, $fontSize, 0, $x, $y, $foreground, $fontFile, $initials);

// ---------------- OUTPUT ----------------
header('Content-Type: image/png');
imagepng($image);
imagedestroy($image);
exit;
