<?php

require_once __DIR__.'/version.php';
if (version_compare(PHP_VERSION, RELIVE_MIN_PHP, '<')) die('ReLiveCMS: потрібен PHP '.RELIVE_MIN_PHP.' або новіший. На сервері встановлено '.PHP_VERSION.'.');

define('HOME', dirname(__DIR__));

if (!is_file(__DIR__.'/config.php')) {header('location: /install/'); exit;}
$config = require __DIR__.'/config.php';
define('APP_KEY', $config['app_key']);

// Помилки пишуться у закритий журнал, а не на сторінку
error_reporting(E_ALL);
ini_set('display_errors', !empty($config['debug']) ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__.'/logs/php-errors.log');

date_default_timezone_set($config['timezone'] ?: 'Europe/Kyiv');
mb_internal_encoding('UTF-8');
ini_set('default_charset', 'UTF-8');

require_once __DIR__.'/helpers.php';
require_once __DIR__.'/security.php';
require_once __DIR__.'/mail.php';

// Початкові значення змінних, спільних для всіх сторінок
$track_num = -1;
$user_id = false;
$user = array('id' => 0, 'level' => 0, 'ban' => 0);
$arr_user = false;
$ajax_query = false;
$err = $err1 = $err2 = $err3 = $err4 = $flood = $reg = false;
$save = $ok = $location = $search = $adm = $title = $city = '';
$index = false;
$p = 1;
$cp = 0;
$window = $_POST['window'] ?? '';
$ajax = $_POST['ajax'] ?? '';
if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') == 'xmlhttprequest') $ajax_query = true;

secure_session_start();
security_headers();

foreach ($_GET as $check_url) {
	if (!is_string($check_url)) {header('location: /'); exit;}
}

mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = @new mysqli($config['db_host'], $config['db_user'], $config['db_pass'], $config['db_name'], (int)$config['db_port']);
if ($mysqli->connect_errno) {
	error_log('DB connect: '.$mysqli->connect_error);
	simple_page('Сайт тимчасово недоступний', 'Не вдалося з\'єднатися з базою даних. Спробуйте пізніше.', 503);
}
$mysqli->set_charset('utf8mb4');
// Старі запити LiveBook не заповнюють усі поля, тому строгий режим для них вимкнено
$mysqli->query("SET SESSION sql_mode = ''");

$system = db_row("SELECT * FROM `settings` WHERE `id` = 1 LIMIT 1") ?: array();
$res_settings = $mysqli->query("SELECT `name`, `value` FROM `settings_extra`");
if ($res_settings == false || db_version_old()) simple_page('Потрібне оновлення бази даних', 'Файли ReLiveCMS новіші за базу даних. Адміністратору потрібно запустити <a href="/install/update.php">оновлення</a>.', 503);
while ($row = $res_settings->fetch_assoc()) $system[$row['name']] = $row['value'];

function db_version_old() {
	$row = db_row("SELECT `value` FROM `settings_extra` WHERE `name` = 'db_version'");
	return (int)($row['value'] ?? 0) < RELIVE_DB_VERSION;
}

// Адреса сайту береться з налаштувань, щоб заголовок Host не міг підмінити посилання
$site_host = $system['url'];
if (in_array($_SERVER['HTTP_HOST'] ?? '', array('www.'.$site_host, preg_replace('/^www\./', '', $site_host)))) $site_host = $_SERVER['HTTP_HOST'];
define('URL', (is_https() ? 'https://' : 'http://').$site_host);

function go($link) {
	// Перехід лише в межах сайту
	$host = parse_url((string)$link, PHP_URL_HOST);
	if (empty($link) || ($host && $host != parse_url(URL, PHP_URL_HOST) && empty($GLOBALS['allow_external_go']))) $link = URL.'/';
	header('location: '.str_replace(array("\r", "\n"), '', $link)); exit;
}

// Очищення тексту від користувача. У базі текст зберігається вже безпечним для HTML
function check($str) {
	global $mysqli;
	if (!is_string($str) && !is_numeric($str)) $str = '';
	$str = mb_scrub((string)$str, 'UTF-8');
	$str = htmlentities(trim($str), ENT_QUOTES, 'UTF-8');
	$str = nl2br($str);
	$str = preg_replace('/[\x00-\x1F]/', '', $str);
	$str = str_replace('\\', '&#92;', $str);
	$str = str_replace('|', 'I', $str);
	$str = str_replace('<br /><br /><br />', '<br />', $str);
	return mysqli_real_escape_string($mysqli, $str);
}

function links($text) {
	$text = preg_replace("/(^|[\n ])([\w]*?)((ht|f)tp(s)?:\/\/[\w]+[^ \,\"\n\r\t<]*)/isu", "$1$2<a href=\"$3\" target=\"_blank\" rel=\"noopener nofollow\">$3</a>", str_replace("<br />", "\n", (string)$text));
	return str_replace("\n", "<br />", (string)$text);
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!empty($config['trust_proxy']))
{
	$forwarded = trim(explode(',', $_SERVER['HTTP_CF_CONNECTING_IP'] ?? ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0]);
	if (filter_var($forwarded, FILTER_VALIDATE_IP)) $ip = $forwarded;
}
if (!filter_var($ip, FILTER_VALIDATE_IP)) die('Unknown');
$ua = text_limit(check($_SERVER['HTTP_USER_AGENT'] ?? ''), 500);

function check_mobile() {
	$ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
	foreach (array('ipad', 'iphone', 'android', 'pocket', 'palm', 'windows ce', 'windowsce', 'cellphone', 'opera mobi', 'ipod', 'small', 'sharp', 'sonyericsson', 'symbian', 'opera mini', 'nokia', 'htc_', 'samsung', 'motorola', 'smartphone', 'blackberry', 'playstation portable', 'tablet browser') as $value)
		if (strpos($ua, $value) !== false) return true;
	return false;
}

$is_mobile_device = check_mobile();
$device = $is_mobile_device ? 'Mobile' : 'Computer';

require_once HOME.'/autoload/user.php';

csrf_guard();
ob_start('csrf_output_filter');
