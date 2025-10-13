<?php
// avatar.php

$name = isset($_GET['name']) ? $_GET['name'] : 'User';
$size = isset($_GET['size']) ? (int)$_GET['size'] : 128;
$bg = isset($_GET['background']) ? '#' . preg_replace('/[^a-f0-9]/i', '', $_GET['background']) : '#cccccc';
$color = isset($_GET['color']) ? '#' . preg_replace('/[^a-f0-9]/i', '', $_GET['color']) : '#ffffff';

// Extract initials
$words = preg_split("/[\s]+/", trim($name));
$initials = '';
foreach ($words as $w) {
    $initials .= strtoupper($w[0]);
    if (strlen($initials) >= 2) break;
}

// Create image
$image = imagecreate($size, $size);
$bgColor = sscanf($bg, "#%02x%02x%02x");
$fgColor = sscanf($color, "#%02x%02x%02x");

$background = imagecolorallocate($image, $bgColor[0], $bgColor[1], $bgColor[2]);
$foreground = imagecolorallocate($image, $fgColor[0], $fgColor[1], $fgColor[2]);

// Fill background
imagefill($image, 0, 0, $background);

// Set font
$fontSize = $size * 0.4;
$fontFile = __DIR__ . '/fonts/OpenSans-Bold.ttf'; // Add your own TTF font
$textBox = imagettfbbox($fontSize, 0, $fontFile, $initials);
$textWidth = abs($textBox[4] - $textBox[0]);
$textHeight = abs($textBox[5] - $textBox[1]);
$x = ($size - $textWidth) / 2;
$y = ($size + $textHeight) / 2;

// Render initials
imagettftext($image, $fontSize, 0, $x, $y, $foreground, $fontFile, $initials);

// Output image
header('Content-Type: image/png');
imagepng($image);
imagedestroy($image);
