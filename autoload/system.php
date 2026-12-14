<?php

/*
 * Перевірка сервера, резервні копії, сховище. Використовують інсталятор, оновлення та адмін-панель,
 * тому файл не залежить від решти CMS.
 */

function db_tables($db) {
	$list = array();
	$res = $db->query("SHOW TABLES");
	while ($row = $res->fetch_row()) $list[] = $row[0];
	return $list;
}

// Повна копія бази засобами PHP (mysqldump на хостингу часто недоступний)
function db_backup($db, $label, &$error) {
	$dir = HOME.'/incfiles/backup';
	$gz = function_exists('gzopen');
	// Випадкова частина назви: файл не вгадати, навіть якщо .htaccess не діє
	$name = 'db_'.date('Y-m-d_H-i-s').'_'.$label.'_'.bin2hex(random_bytes(8)).'.sql'.($gz ? '.gz' : '');
	$f = $gz ? @gzopen($dir.'/'.$name, 'wb6') : @fopen($dir.'/'.$name, 'wb');
	if (!$f) {$error = 'папка incfiles/backup недоступна для запису'; return false;}
	$ok = true;
	$write = function ($str) use ($f, $gz, &$ok) {
		if (($gz ? gzwrite($f, $str) : fwrite($f, $str)) !== strlen($str)) $ok = false;
	};

	$write("-- ReLiveCMS ".RELIVE_VERSION.", ".date('c')."\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n");
	foreach (db_tables($db) as $table)
	{
		$create = $db->query("SHOW CREATE TABLE `".$table."`");
		$row = $create ? $create->fetch_row() : null;
		if (!$row) {$ok = false; $error = $db->error; break;}
		$write("DROP TABLE IF EXISTS `".$table."`;\n".$row[1].";\n");
		$res = $db->query("SELECT * FROM `".$table."`", MYSQLI_USE_RESULT);
		if (!$res) {$ok = false; $error = $db->error; break;}
		$buf = '';
		while ($row = $res->fetch_row())
		{
			$values = array();
			foreach ($row as $v) $values[] = $v === null ? 'NULL' : "'".$db->real_escape_string((string)$v)."'";
			$line = '('.implode(',', $values).')';
			if ($buf !== '' && strlen($buf) + strlen($line) > 500000) {$write($buf.";\n"); $buf = '';}
			$buf .= ($buf === '' ? "INSERT INTO `".$table."` VALUES\n" : ",\n").$line;
		}
		$res->free();
		if ($buf !== '') $write($buf.";\n");
		$write("\n");
	}
	$gz ? gzclose($f) : fclose($f);
	if (!$ok) {@unlink($dir.'/'.$name); $error = $error ?: 'не вдалося записати файл'; return false;}
	return $name;
}

// Папки, у які пише CMS
function write_dirs() {
	return array('incfiles', 'incfiles/logs', 'incfiles/backup', 'files', 'files/audio', 'files/avatars', 'files/covers', 'files/gifts', 'files/groups', 'files/groups/avatars', 'files/groups/wall', 'files/mail', 'files/photos', 'files/site', 'files/video', 'files/wall');
}

// Перевірки: array(назва, чи виконано, чи обов'язково, пояснення)
function system_extensions() {
	$list = array();
	foreach (array('mysqli' => 'база даних', 'mbstring' => 'українські тексти', 'gd' => 'зображення', 'fileinfo' => 'перевірка типу файлів', 'json' => 'обмін даними') as $ext => $why) $list[] = array($ext, extension_loaded($ext), true, $why);
	if (extension_loaded('gd')) $list[] = array('JPEG у GD', function_exists('imagejpeg') && (imagetypes() & IMG_JPG), true, 'збереження зображень');
	foreach (array('curl' => 'вхід через соцмережі, обкладинки відео', 'exif' => 'поворот фото з телефону', 'zlib' => 'стиснення резервних копій', 'openssl' => 'пошта через SMTP') as $ext => $why) $list[] = array($ext, extension_loaded($ext), false, $why);
	return $list;
}

function system_dirs() {
	$list = array();
	foreach (write_dirs() as $dir)
	{
		if (!is_dir(HOME.'/'.$dir)) @mkdir(HOME.'/'.$dir, 0755, true);
		$list[] = array('Запис у '.$dir.'/', is_writable(HOME.'/'.$dir), true, 'права 755 або 775');
	}
	return $list;
}

function server_checks() {
	return array_merge(array(array('PHP '.RELIVE_MIN_PHP.' або новіший', version_compare(PHP_VERSION, RELIVE_MIN_PHP, '>='), true, 'зараз '.PHP_VERSION)), system_extensions(), system_dirs());
}

// Перевірка конфігурації працюючого сайту для адмін-панелі
function system_checks() {
	global $config;
	$list = array();
	$list[] = array('Показ помилок відвідувачам вимкнено', empty($config['debug']), false, 'параметр debug у incfiles/config.php');
	$list[] = array('Сайт працює через HTTPS', is_https(), false, 'увімкніть сертифікат у панелі хостингу');
	$perms = fileperms(HOME.'/incfiles/config.php') & 0777;
	$list[] = array('Файл налаштувань закрито для інших користувачів сервера', ($perms & 0007) == 0, false, 'зараз '.decoct($perms).', рекомендовано 640');
	$list[] = array('Інсталятор заблоковано', is_file(HOME.'/incfiles/config.php'), true, 'повторне встановлення неможливе, поки є incfiles/config.php');
	foreach (array('.htaccess', 'files/.htaccess', 'incfiles/.htaccess', 'incfiles/backup/.htaccess', 'incfiles/logs/.htaccess', 'files/mail/.htaccess') as $file) if (!is_file(HOME.'/'.$file)) $list[] = array('Немає файла '.$file, false, true, 'завантажте його з дистрибутива');
	return array_merge($list, array_filter(system_dirs(), function ($c) { return !$c[1]; }));
}

function system_storage() {
	$names = array('files/photos' => 'Фотоальбоми', 'files/avatars' => 'Аватарки', 'files/covers' => 'Обкладинки', 'files/wall' => 'Вкладення стін', 'files/groups' => 'Спільноти', 'files/audio' => 'Аудіо', 'files/video' => 'Заставки відео', 'files/mail' => 'Вкладення повідомлень', 'files/gifts' => 'Подарунки', 'incfiles/backup' => 'Резервні копії', 'incfiles/logs' => 'Журнали');
	$list = array();
	foreach ($names as $dir => $name) $list[$name] = dir_size(HOME.'/'.$dir);
	global $mysqli;
	$row = db_row("SELECT SUM(`data_length` + `index_length`) AS `size` FROM `information_schema`.`tables` WHERE `table_schema` = DATABASE()");
	$list['База даних'] = (int)($row['size'] ?? 0);
	return $list;
}

function dir_size($dir) {
	if (!is_dir($dir)) return 0;
	$size = 0;
	foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $file) if ($file->isFile()) $size += $file->getSize();
	return $size;
}

function system_backup(&$error) {
	global $mysqli;
	set_time_limit(0);
	return db_backup($mysqli, 'manual', $error);
}
