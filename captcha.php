<?php

require_once 'incfiles/core.php';

// Один код діє для однієї спроби (captcha_valid його видаляє)
$_SESSION['code'] = (string)random_int(10000, 99999);

$w = 130; $h = 44;
$small = imagecreatetruecolor(65, 22);
imagefill($small, 0, 0, imagecolorallocate($small, 246, 248, 249));
foreach (str_split($_SESSION['code']) as $i => $c) imagestring($small, 5, 5 + $i * 12 + random_int(-1, 1), random_int(0, 6), $c, imagecolorallocate($small, random_int(20, 120), random_int(60, 130), random_int(80, 150)));
for ($i = 0; $i < 4; $i++) imageline($small, random_int(0, 65), random_int(0, 22), random_int(0, 65), random_int(0, 22), imagecolorallocate($small, random_int(150, 210), random_int(170, 215), random_int(170, 215)));

$img = imagecreatetruecolor($w, $h);
imagecopyresampled($img, $small, 0, 0, 0, 0, $w, $h, 65, 22);

// Легке хвилясте спотворення
$out = imagecreatetruecolor($w, $h);
imagefill($out, 0, 0, imagecolorallocate($out, 246, 248, 249));
$phase = random_int(0, 628) / 100;
for ($x = 0; $x < $w; $x++) imagecopy($out, $img, $x, (int)round(sin($x / 13 + $phase) * 3), $x, 0, 1, $h);

ob_end_clean();
header('Content-Type: image/png');
header('Cache-Control: no-store');
imagepng($out);
