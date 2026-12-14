<?php

/*
 * Завантаження файлів. Назва та розширення від користувача не використовуються:
 * зображення перекодовуються у JPG, інші файли отримують випадкову назву.
 */

function upload_max_bytes() {
	$mb = max(1, (int)setting('upload_max', 10));
	return $mb * 1048576;
}

function ini_bytes($value) {
	$value = trim((string)$value);
	$n = (float)$value;
	switch (strtolower(substr($value, -1))) {case 'g': $n *= 1024; case 'm': $n *= 1024; case 'k': $n *= 1024;}
	return (int)$n;
}

// Приводить $_FILES[$name] (один або кілька файлів) до звичайного списку
function upload_files($name) {
	$f = $_FILES[$name] ?? null;
	if (!$f) return array();
	if (!is_array($f['name'])) return array($f);
	$list = array();
	foreach ($f['name'] as $i => $n) $list[] = array('name' => $n, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]);
	return $list;
}

// Загальна перевірка; повертає текст помилки або false
function upload_error($file) {
	if ($file['error'] == UPLOAD_ERR_NO_FILE) return lang('Файл не выбран.','Файл не вибрано.');
	if ($file['error'] == UPLOAD_ERR_INI_SIZE || $file['error'] == UPLOAD_ERR_FORM_SIZE || $file['size'] > upload_max_bytes()) return lang('Файл слишком большой. Максимум','Файл завеликий. Максимум').' '.upload_max_text().'.';
	if ($file['error'] != UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size'] == 0) return lang('Не удалось загрузить файл.','Не вдалося завантажити файл.');
	return false;
}

function file_mime($path) {
	$info = new finfo(FILEINFO_MIME_TYPE);
	return (string)$info->file($path);
}

// Перевіряє, що файл справді зображення і його можна відкрити без перевитрати пам'яті
function image_error($file) {
	$err = upload_error($file);
	if ($err) return $err;
	$size = @getimagesize($file['tmp_name']);
	$types = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');
	if (!$size || !in_array($size['mime'], $types) || !in_array(file_mime($file['tmp_name']), $types)) return lang('Можно загружать только JPG, PNG, GIF и WebP.','Можна завантажувати лише JPG, PNG, GIF та WebP.');
	if ($size[0] < 1 || $size[1] < 1 || $size[0] > 12000 || $size[1] > 12000) return lang('Слишком большие размеры изображения.','Завеликі розміри зображення.');
	$limit = ini_bytes(ini_get('memory_limit'));
	// Оригінал у пам'яті та зменшена копія: приблизно 5 байтів на піксель
	if ($limit > 0 && memory_get_usage() + $size[0] * $size[1] * 5 + 2560 * 2560 * 5 > $limit) return lang('Серверу не хватает памяти для такого изображения. Уменьшите его.','Серверу бракує пам\'яті для такого зображення. Зменште його.');
	return false;
}

function image_open($path) {
	$img = @imagecreatefromstring((string)file_get_contents($path));
	if (!$img) return false;
	if (!imageistruecolor($img)) imagepalettetotruecolor($img);

	// Фото з телефону: поворот за EXIF (самі метадані, зокрема координати, не зберігаються)
	if (function_exists('exif_read_data') && file_mime($path) == 'image/jpeg')
	{
		$exif = @exif_read_data($path);
		$angle = array(3 => 180, 6 => -90, 8 => 90)[$exif['Orientation'] ?? 0] ?? 0;
		if ($angle) $img = imagerotate($img, $angle, 0);
	}
	return $img;
}

// Копія: вміщена в $w x $h або обрізана по центру ($crop). Менші зображення не збільшуються
function image_copy($img, $w, $h, $crop, $path, $quality = 85) {
	$iw = imagesx($img); $ih = imagesy($img);
	$sx = $sy = 0; $sw = $iw; $sh = $ih;
	if ($crop)
	{
		$k = $w / $h;
		if ($iw / $ih > $k) {$sw = (int)round($ih * $k); $sx = (int)(($iw - $sw) / 2);}
		else {$sh = (int)round($iw / $k); $sy = (int)(($ih - $sh) / 2);}
		$nw = min($w, $sw); $nh = (int)round($nw / $k);
	}
	else
	{
		$k = min(1, $w / $iw, $h / $ih);
		$nw = (int)round($iw * $k); $nh = (int)round($ih * $k);
	}
	$nw = max(1, $nw); $nh = max(1, $nh);
	$new = imagecreatetruecolor($nw, $nh);
	imagefill($new, 0, 0, imagecolorallocate($new, 255, 255, 255));
	imagecopyresampled($new, $img, 0, 0, $sx, $sy, $nw, $nh, max(1, $sw), max(1, $sh));
	imageinterlace($new, true);
	return imagejpeg($new, $path, $quality);
}

function make_dirs($dir, $sub = array()) {
	foreach (array_merge(array(''), $sub) as $s) if (!is_dir($dir.'/'.$s)) @mkdir($dir.'/'.$s, 0755, true);
	return is_writable($dir);
}

/*
 * Зберігає зображення та його копії: icons (100), mini (300), preview (900), оригінал до 2560 px.
 * Повертає назву файла або false; текст помилки - у $error.
 */
function image_save($file, $dir, &$error = null) {
	$error = image_error($file);
	if ($error) return false;
	$path = HOME.'/files/'.$dir;
	if (!make_dirs($path, array('icons', 'mini', 'preview'))) {$error = lang('Папка для загрузки недоступна для записи.','Папка для завантаження недоступна для запису.'); return false;}
	$img = image_open($file['tmp_name']);
	if (!$img) {$error = lang('Изображение повреждено.','Зображення пошкоджене.'); return false;}
	$name = new_file_name();
	if (!image_copy($img, 2560, 2560, false, $path.'/'.$name, 88)) {$error = lang('Не удалось сохранить файл.','Не вдалося зберегти файл.'); return false;}
	image_copy($img, 100, 100, true, $path.'/icons/'.$name);
	image_copy($img, 300, 300, true, $path.'/mini/'.$name);
	image_copy($img, 900, 900, false, $path.'/preview/'.$name);
	return $name;
}

function image_delete($dir, $name) {
	$name = basename((string)$name);
	if ($name === '') return;
	foreach (array('', 'icons/', 'mini/', 'preview/') as $sub) if (is_file(HOME.'/files/'.$dir.'/'.$sub.$name)) @unlink(HOME.'/files/'.$dir.'/'.$sub.$name);
}

function upload_max_text() {
	return round(min(upload_max_bytes(), ini_bytes(ini_get('upload_max_filesize')) ?: PHP_INT_MAX) / 1048576).' МБ';
}
