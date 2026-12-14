<?php

/*
 * Сесії, CSRF, паролі та токени входу.
 */

function is_https() {
	global $config;
	if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) != 'off') return true;
	if (($_SERVER['SERVER_PORT'] ?? '') == '443') return true;
	return !empty($config['trust_proxy']) && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') == 'https';
}

function secure_session_start() {
	if (session_status() == PHP_SESSION_ACTIVE) return;
	ini_set('session.use_strict_mode', '1');
	ini_set('session.use_only_cookies', '1');
	ini_set('session.use_trans_sid', '0');
	session_name('sid');
	session_set_cookie_params(array('lifetime' => 0, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax'));
	session_start();
}

function cookie_set($name, $value, $days = 365, $httponly = true) {
	setcookie($name, $value, array('expires' => $days > 0 ? time() + 86400 * $days : 1, 'path' => '/', 'secure' => is_https(), 'httponly' => $httponly, 'samesite' => 'Lax'));
}

// Заголовки безпеки для всіх сторінок
function security_headers() {
	header('X-Content-Type-Options: nosniff');
	header('X-Frame-Options: SAMEORIGIN');
	header('Referrer-Policy: strict-origin-when-cross-origin');
	header('Cache-Control: private, no-cache');
}


// --- CSRF ---

// Ключ прив'язаний до cookie входу, тому не застаріває разом із сесією
function csrf_token() {
	$bind = !empty($_COOKIE['rl_auth']) && is_string($_COOKIE['rl_auth']) ? $_COOKIE['rl_auth'] : session_id();
	return hash_hmac('sha256', 'csrf|'.$bind, APP_KEY);
}

function csrf_field() {
	return '<input type="hidden" name="csrf" value="'.csrf_token().'"/>';
}

function csrf_valid() {
	$token = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
	return is_string($token) && $token !== '' && hash_equals(csrf_token(), $token);
}

// Чи змінює це посилання дані (лайк, видалення, вступ до групи тощо)
function is_action_link() {
	$script = ltrim(substr(str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? ''), strlen(str_replace('\\', '/', HOME))), '/');
	$name = basename($script);

	if ($script == 'exit.php' || $script == 'ajax/addtrack.php') return true;
	if ($name == 'like.php' || $name == 'select.php') return true;
	if ($script == 'groups/forum/theme.php' && !empty($_GET['type'])) return true;
	if ($script == 'friends/del.php' || $script == 'friends/new.php') return ($_GET['send'] ?? '') == 'ok';

	foreach (array('del', 'del_post', 'del_comm', 'del_photo', 'del_video', 'del_audio', 'del_avatar', 'del_z', 'update', 'ok', 'no', 'add',
		'admin', 'moder', 'u', 'blacklist', 'group', 'fix', 'pin_post', 'pin_comm', 'refresh_updates') as $key) if (!empty($_GET[$key])) return true;

	return false;
}

/*
 * Кожен POST повинен мати токен. Посилання, що змінюють дані, працюють через AJAX (токен у заголовку),
 * а відкриті напряму показують сторінку підтвердження з токеном.
 */
function csrf_guard() {
	$post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') == 'POST';
	if ((!$post && !is_action_link()) || csrf_valid()) return;

	if (!$post)
	{
		simple_page(lang('Подтверждение', 'Підтвердження'), lang('Подтвердите действие.', 'Підтвердьте дію.').'<br/><br/>
		<form method="post" action="'.h($_SERVER['REQUEST_URI'] ?? '/').'">'.csrf_field().'
		<input class="button2" type="submit" value="'.lang('Продолжить', 'Продовжити').'"/> <a class="button2" id="bg_orange" href="/">'.lang('Отменить', 'Скасувати').'</a></form>');
	}

	// POST більший за post_max_size приходить порожнім, тож токена в ньому немає
	if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0)
		simple_page(lang('Файл слишком большой', 'Файл завеликий'), lang('Файл превышает лимит сервера.', 'Файл перевищує ліміт сервера.'), 413);

	simple_page(lang('Сессия устарела', 'Сесія застаріла'), lang('Обновите страницу и попробуйте еще раз.', 'Оновіть сторінку та спробуйте ще раз.'), 403);
}

// Додає токен у всі POST-форми сторінки, щоб не правити кожну форму вручну
function csrf_output_filter($html) {
	if (stripos($html, '<form') === false) return $html;
	$out = preg_replace_callback('/<form\b[^>]*\bmethod\s*=\s*["\']post["\'][^>]*>/i', function ($m) { return $m[0].csrf_field(); }, $html);
	return $out === null ? $html : $out;
}

// Проста сторінка-повідомлення без меню
function simple_page($title, $text, $code = 200) {
	http_response_code($code);
	$v = defined('RELIVE_VERSION') ? RELIVE_VERSION : '';
	die('<!DOCTYPE html>
	<html lang="uk">
	<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<link rel="stylesheet" href="/design/style.css?r='.$v.'" type="text/css"/>
	<title>'.$title.'</title>
	</head>
	<body class="simple_page">
	<div class="simple_box"><div class="title">'.$title.'</div><div class="block">'.$text.'</div></div>
	</body>
	</html>');
}


// --- Паролі ---

// Формат LiveBook: md5(md5(check($pass)))
function password_is_legacy($hash) {
	return (bool)preg_match('/^[a-f0-9]{32}$/', (string)$hash);
}

function password_check($pass, $hash) {
	if (password_is_legacy($hash)) return hash_equals($hash, md5(md5(check($pass))));
	return password_verify($pass, (string)$hash);
}

function password_make($pass) {
	return password_hash($pass, PASSWORD_DEFAULT);
}

// Повертає текст помилки або false
function password_problem($pass) {
	if (mb_strlen($pass) < 8) return lang('Пароль должен содержать не менее 8 символов.', 'Пароль має містити щонайменше 8 символів.');
	if (strlen($pass) > 72) return lang('Пароль слишком длинный.', 'Пароль задовгий.');
	return false;
}


// --- Вхід ---

// Створює токен входу. У cookie лежить випадковий ключ, у базі - лише його хеш
function auth_login($id) {
	global $mysqli, $ip, $ua, $device;
	$selector = bin2hex(random_bytes(12));
	$secret = bin2hex(random_bytes(32));
	db_exec("INSERT INTO `auth_tokens` (`selector`, `hash`, `user_id`, `ip`, `ua`, `time`, `uptime`) VALUES (?, ?, ?, ?, ?, ?, ?)",
		array($selector, hash('sha256', $secret), $id, $ip, mb_substr($ua, 0, 250), time(), time()));
	session_regenerate_id(true);
	cookie_set('rl_auth', $selector.':'.$secret);
	cookie_set('uid', '', 0);
	cookie_set('upass', '', 0);
	$mysqli->query("UPDATE `users` SET `online` = 1, `visit` = '".time()."', `ip` = '".$ip."', `ua` = '".$ua."', `device` = '".$device."' WHERE `id` = '".(int)$id."' LIMIT 1");
}

function auth_current() {
	$cookie = $_COOKIE['rl_auth'] ?? '';
	if (!is_string($cookie) || !preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $cookie, $m)) return null;
	$row = db_row("SELECT * FROM `auth_tokens` WHERE `selector` = '".$m[1]."' LIMIT 1");
	if (!$row || $row['uptime'] < time() - 86400 * 365 || !hash_equals($row['hash'], hash('sha256', $m[2]))) return null;
	return $row;
}

function auth_logout() {
	$row = auth_current();
	if ($row) db_exec("DELETE FROM `auth_tokens` WHERE `id` = ?", array($row['id']));
	cookie_set('rl_auth', '', 0);
	$_SESSION = array();
	session_destroy();
}

// Захист від перебору: не більше 10 невдалих спроб з однієї IP і 10 для однієї адреси за 15 хвилин
function login_blocked($mail) {
	global $ip;
	$since = time() - 900;
	return db_count("`login_attempts` WHERE `ip` = '".esc($ip)."' AND `time` > ".$since) >= 10
		|| db_count("`login_attempts` WHERE `mail` = '".esc($mail)."' AND `time` > ".$since) >= 10;
}

function login_failed($mail) {
	global $ip;
	db_exec("INSERT INTO `login_attempts` (`ip`, `mail`, `time`) VALUES (?, ?, ?)", array($ip, mb_substr($mail, 0, 100), time()));
	db_exec("DELETE FROM `login_attempts` WHERE `time` < ?", array(time() - 86400));
}


// --- Ролі сайту: 1 - адміністратор, 2 і більше - модератор, 0 - користувач ---

function is_admin($arr = null) {
	global $user;
	return (int)(($arr ?? $user)['level'] ?? 0) == 1;
}

function is_moder($arr = null) {
	global $user;
	return (int)(($arr ?? $user)['level'] ?? 0) > 0;
}

// Чи можна застосувати санкції: модератор не чіпає персонал, адміністратор - інших адміністраторів
function can_moderate_user($arr) {
	global $user, $user_id;
	if (empty($arr['id']) || $arr['id'] == $user_id || is_admin($arr)) return false;
	return is_admin() || (is_moder() && !is_moder($arr));
}

// Журнал дій адміністрації
function admin_log($action, $item = '') {
	global $user_id, $ip;
	db_exec("INSERT INTO `admin_log` (`user_id`, `action`, `item`, `ip`, `time`) VALUES (?, ?, ?, ?, ?)", array((int)$user_id, $action, mb_substr(plain((string)$item), 0, 250), $ip, time()));
}


// Код із зображення captcha.php; діє один раз
function captcha_valid() {
	$code = $_SESSION['code'] ?? '';
	unset($_SESSION['code']);
	return $code !== '' && hash_equals($code, trim((string)($_POST['code'] ?? '')));
}

function captcha_field() {
	return '<label>'.lang('Код с картинки','Код із зображення').'</label>
	<div class="captcha"><img src="'.URL.'/captcha.php?r='.time().'" alt="captcha" width="130" height="44" title="'.lang('Обновить','Оновити').'" onclick="this.src=\'/captcha.php?r=\'+Date.now()"/>
	<input class="input2" name="code" maxlength="5" size="6" inputmode="numeric" autocomplete="off" required/></div>';
}
