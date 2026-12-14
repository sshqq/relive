<?php

/*
 * Спільні функції інсталятора та оновлення бази даних.
 */

if (count(get_included_files()) == 1) exit;

require_once __DIR__.'/../incfiles/version.php';
define('HOME', dirname(__DIR__));
require_once HOME.'/autoload/system.php';

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', HOME.'/incfiles/logs/php-errors.log');
mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Kyiv');
set_time_limit(0);
mysqli_report(MYSQLI_REPORT_OFF);

session_name('relive_install');
session_set_cookie_params(array('path' => '/install/', 'httponly' => true, 'samesite' => 'Strict'));
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function h($str) {
	return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function field($name, $default = '') {
	return is_string($_POST[$name] ?? null) ? trim($_POST[$name]) : $default;
}

function post_ok() {
	return ($_SERVER['REQUEST_METHOD'] ?? '') == 'POST' && hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''));
}

function page_head($title) {
	echo '<!DOCTYPE html>
	<html lang="uk">
	<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<link rel="icon" href="/design/img/favicon.ico"/>
	<link rel="stylesheet" href="/design/phosphor/style.css"/>
	<link rel="stylesheet" href="/design/style.css?r='.RELIVE_VERSION.'"/>
	<title>'.$title.'</title>
	</head>
	<body class="install">
	<div class="install_box">
	<div class="install_logo"><img src="/design/img/logo.svg" alt="ReLiveCMS"/></div>
	<div class="title">'.$title.'</div>';
}

function page_foot() {
	echo '<div class="time install_foot">ReLiveCMS '.RELIVE_VERSION.'</div></div></body></html>';
}

function db_open($c, &$error) {
	$db = @new mysqli($c['db_host'], $c['db_user'], $c['db_pass'], $c['db_name'], (int)$c['db_port']);
	if ($db->connect_errno) {$error = $db->connect_error; return null;}
	$db->set_charset('utf8mb4');
	$db->query("SET SESSION sql_mode = ''");
	return $db;
}

// Розбиває SQL-файл на запити, не зачіпаючи ";" усередині рядків
function sql_split($sql) {
	$list = array(); $buf = ''; $q = '';
	$len = strlen($sql);
	for ($i = 0; $i < $len; $i++)
	{
		$c = $sql[$i];
		if ($q !== '')
		{
			$buf .= $c;
			if ($c == '\\' && $q != '`' && $i + 1 < $len) $buf .= $sql[++$i];
			else if ($c == $q) $q = '';
			continue;
		}
		if ($c == '-' && substr($sql, $i, 2) == '--') {while ($i < $len && $sql[$i] != "\n") $i++; $buf .= "\n"; continue;}
		if ($c == '/' && substr($sql, $i, 2) == '/*') {$i = strpos($sql, '*/', $i); if ($i === false) break; $i++; continue;}
		if ($c == "'" || $c == '"' || $c == '`') $q = $c;
		if ($c == ';') {if (trim($buf) !== '') $list[] = trim($buf); $buf = ''; continue;}
		$buf .= $c;
	}
	if (trim($buf) !== '') $list[] = trim($buf);
	return $list;
}

/*
 * Виконує SQL-файл. Повтор безпечний: вже наявні стовпці та ключі пропускаються,
 * початкові дані додаються лише у порожні таблиці.
 */
function sql_run($db, $file) {
	foreach (sql_split((string)file_get_contents($file)) as $sql)
	{
		if (preg_match('/^SET\b/i', $sql)) continue;
		if (preg_match('/^INSERT INTO `(\w+)`/i', $sql, $m) && ($res = $db->query("SELECT 1 FROM `".$m[1]."` LIMIT 1")) && $res->num_rows) continue;
		if ($db->query($sql)) continue;
		// 1050 таблиця є, 1060 стовпець є, 1061 ключ є, 1091 немає чого видаляти
		if (in_array($db->errno, array(1050, 1060, 1061, 1091))) continue;
		return basename($file).': '.$db->error.' ['.mb_substr($sql, 0, 120).']';
	}
	return false;
}

function db_version($db) {
	$res = $db->query("SELECT `value` FROM `settings_extra` WHERE `name` = 'db_version'");
	$row = $res ? $res->fetch_row() : null;
	return (int)($row[0] ?? 0);
}

function setting_write($db, $name, $value) {
	return $db->execute_query("INSERT INTO `settings_extra` (`name`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)", array($name, (string)$value));
}

function migrations() {
	$list = array();
	foreach (glob(__DIR__.'/migrations/*.sql') as $file) $list[(int)basename($file)] = $file;
	ksort($list);
	return $list;
}

// Виконує нові міграції по черзі, перед кожною - резервна копія. Повертає текст помилки або false
function migrate($db, $backup = true, &$log = array()) {
	foreach (migrations() as $n => $file)
	{
		if ($n <= db_version($db)) continue;
		if ($backup)
		{
			$name = db_backup($db, 'before_'.sprintf('%03d', $n), $error);
			if (!$name) return 'Резервна копія не створена, оновлення зупинено: '.$error;
			$log[] = 'Резервна копія: incfiles/backup/'.$name;
		}
		$error = sql_run($db, $file);
		if ($error) return $error;
		if (!setting_write($db, 'db_version', $n)) return $db->error;
		$log[] = 'Виконано міграцію '.basename($file);
	}
	return false;
}

function checks_html($checks) {
	$html = '<div class="install_checks">';
	foreach ($checks as $c) $html .= '<div class="'.($c[1] ? 'check_ok' : ($c[2] ? 'check_err' : 'check_warn')).'"><i class="ph ph-'.($c[1] ? 'check-circle' : ($c[2] ? 'x-circle' : 'warning-circle')).'"></i> '.h($c[0]).' <span class="time">'.h($c[3]).($c[1] || $c[2] ? '' : ' (необов\'язково)').'</span></div>';
	return $html.'</div>';
}

function checks_passed($checks) {
	foreach ($checks as $c) if (!$c[1] && $c[2]) return false;
	return true;
}

function config_write($config) {
	$file = HOME.'/incfiles/config.php';
	$code = "<?php\n\n// Створено інсталятором ReLiveCMS ".date('d.m.Y H:i').". Опис параметрів - у config.sample.php\n\nreturn ".var_export($config, true).";\n";
	if (@file_put_contents($file, $code, LOCK_EX) === false) return false;
	@chmod($file, 0640);
	return true;
}

function err_html($text) {
	return $text ? '<div class="err"><i class="ph ph-warning-circle"></i> '.$text.'</div>' : '';
}
