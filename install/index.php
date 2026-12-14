<?php

if (version_compare(PHP_VERSION, '8.3.0', '<')) die('ReLiveCMS: потрібен PHP 8.3 або новіший. Зараз '.PHP_VERSION.'. Змініть версію PHP у панелі хостингу.');

require_once __DIR__.'/lib.php';

if (is_file(HOME.'/incfiles/config.php'))
{
	page_head('ReLiveCMS вже встановлено');
	echo '<div class="block">Щоб перевстановити систему, спочатку видаліть файл <b>incfiles/config.php</b>.<br/><br/>
	<a class="button2" href="/">На сайт</a> <a class="button2" href="/install/update.php">Оновлення бази даних</a></div>';
	page_foot(); exit;
}

$checks = server_checks();
$passed = checks_passed($checks);
$error = '';
$host = preg_replace('/[^a-z0-9.:\-]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
$values = array('db_host' => 'localhost', 'db_port' => '3306', 'db_name' => '', 'db_user' => '', 'url' => $host, 'site_name' => 'ReLiveCMS', 'timezone' => 'Europe/Kyiv', 'name' => '', 'surname' => '', 'mail' => '');
foreach ($values as $k => $v) $values[$k] = field($k, $v);

if ($passed && post_ok())
{
	$db_conf = array('db_host' => $values['db_host'], 'db_port' => (int)$values['db_port'] ?: 3306, 'db_user' => $values['db_user'], 'db_pass' => (string)($_POST['db_pass'] ?? ''), 'db_name' => $values['db_name']);
	$pass = (string)($_POST['pass'] ?? '');
	$mode = field('mode', 'new');
	$db = null;

	if (!preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $values['url'])) $error = 'Вкажіть адресу сайту без http:// та без / у кінці.';
	else if (!in_array($values['timezone'], DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC))) $error = 'Невідомий часовий пояс.';
	else if ($values['site_name'] === '') $error = 'Вкажіть назву сайту.';
	else if ($mode == 'new' && (mb_strlen($values['name']) < 2 || mb_strlen($values['surname']) < 2 || !filter_var($values['mail'], FILTER_VALIDATE_EMAIL))) $error = 'Вкажіть ім\'я, прізвище та E-mail адміністратора.';
	else if ($mode == 'new' && (mb_strlen($pass) < 8 || strlen($pass) > 72)) $error = 'Пароль адміністратора має містити від 8 до 72 символів.';
	else if ($mode == 'new' && $pass !== (string)($_POST['pass2'] ?? '')) $error = 'Паролі не збігаються.';
	else
	{
		$db = db_open($db_conf, $db_error);
		if (!$db) $error = 'Немає з\'єднання з базою даних: '.h($db_error);
	}

	if (!$error)
	{
		$tables = db_tables($db);
		$old = in_array('users', $tables) && in_array('wall', $tables) && in_array('settings', $tables);
		if ($mode == 'new' && $old) $error = 'У цій базі вже є дані LiveBook/LbCMS або ReLiveCMS. Оберіть "Оновити наявну базу" або вкажіть іншу, порожню базу.';
		else if ($mode == 'upgrade' && !$old) $error = 'У цій базі немає таблиць LiveBook/LbCMS. Перевірте назву бази.';
	}

	$log = array();
	if (!$error && $mode == 'upgrade')
	{
		$name = db_backup($db, 'before_upgrade', $backup_error);
		if ($name) $log[] = 'Резервна копія: incfiles/backup/'.$name;
		else $error = 'Резервна копія не створена: '.h($backup_error);
	}
	if (!$error)
	{
		foreach (array('install', 'gifts', 'video', 'smiles') as $f) if (!$error && ($e = sql_run($db, __DIR__.'/'.$f.'.sql'))) $error = h($e);
		// Копія вже є, тож перед окремими міграціями її не повторюємо
		if (!$error && ($e = migrate($db, false, $log))) $error = h($e);
	}
	if (!$error)
	{
		$db->execute_query("UPDATE `settings` SET `url` = ?, `updates` = `updates` + 1 WHERE `id` = 1", array($values['url']));
		setting_write($db, 'site_name', $values['site_name']);
		setting_write($db, 'mail_from', 'noreply@'.preg_replace('/(^www\.|:\d+$)/', '', $values['url']));
		if ($mode == 'new')
		{
			$db->execute_query("INSERT INTO `users` SET `name` = ?, `surname` = ?, `mail` = ?, `pass` = ?, `sex` = 1, `level` = 1, `regtime` = ?, `ua` = ''",
				array(h($values['name']), h($values['surname']), h(mb_strtolower($values['mail'])), password_hash($pass, PASSWORD_DEFAULT), time()));
			if ($db->errno) $error = h($db->error);
		}
		else if ($db->query("SELECT `id` FROM `users` WHERE `level` = 1 LIMIT 1")->num_rows == 0) $log[] = 'Увага: у базі немає адміністратора. Встановіть users.level = 1 потрібному користувачу через phpMyAdmin.';
	}
	if (!$error)
	{
		$config = $db_conf + array('app_key' => bin2hex(random_bytes(32)), 'timezone' => $values['timezone'], 'debug' => false, 'trust_proxy' => false,
			'social' => array('google' => array('client_id' => '', 'client_secret' => '', 'redirect_uri' => ''), 'facebook' => array('client_id' => '', 'client_secret' => '', 'redirect_uri' => '')));
		if (!config_write($config)) $error = 'Не вдалося записати incfiles/config.php.';
	}
	if (!$error)
	{
		page_head('ReLiveCMS встановлено');
		echo '<div class="ok"><i class="ph ph-check-circle"></i> '.($mode == 'new' ? 'Нову соціальну мережу створено.' : 'Базу даних оновлено. Користувачі входять зі своїми старими паролями.').'</div>
		<div class="block">'.implode('<br/>', array_map('h', $log)).'<p>Після входу відкрийте Адмін-панель і перевірте налаштування. Папку <b>install</b> можна видалити з хостингу: вона знадобиться лише для наступного оновлення.</p>
		<a class="button2" href="/login.php">Увійти</a></div>';
		page_foot(); exit;
	}
}

$input = function ($name, $label, $type = 'text', $extra = '') use ($values) {
	return '<label>'.$label.'<input class="input" type="'.$type.'" name="'.$name.'" value="'.($type == 'password' ? '' : h($values[$name])).'" '.$extra.'/></label>';
};
$mode = field('mode', 'new');

page_head('Встановлення ReLiveCMS');
echo err_html($error).'<div class="block"><h3>1. Перевірка сервера</h3>'.checks_html($checks).'</div>';
if (!$passed) echo '<div class="err">Виправте позначене червоним і <a href="/install/">перевірте ще раз</a>.</div>';
else echo '<form method="post" action="/install/" class="form_page">
	<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'"/>
	<div class="block"><h3>2. База даних</h3>
	<label class="radio"><input type="radio" name="mode" value="new"'.($mode == 'new' ? ' checked' : '').'/> Нова установка (порожня база)</label>
	<label class="radio"><input type="radio" name="mode" value="upgrade"'.($mode == 'upgrade' ? ' checked' : '').'/> Оновити наявну базу LiveBook / LbCMS зі збереженням даних</label>
	'.$input('db_host', 'Сервер', 'text', 'required').$input('db_port', 'Порт', 'number', 'required').$input('db_name', 'Назва бази', 'text', 'required').$input('db_user', 'Користувач бази', 'text', 'required autocomplete="off"').$input('db_pass', 'Пароль бази', 'password', 'autocomplete="new-password"').'
	</div>
	<div class="block"><h3>3. Сайт</h3>
	'.$input('site_name', 'Назва соціальної мережі', 'text', 'required maxlength="60"').$input('url', 'Адреса без http://', 'text', 'required').$input('timezone', 'Часовий пояс', 'text', 'required').'
	</div>
	<div class="block"><h3>4. Адміністратор</h3>
	<p class="time">Лише для нової установки. У наявній базі адміністратори залишаються.</p>
	'.$input('name', 'Ім\'я', 'text', 'maxlength="30"').$input('surname', 'Прізвище', 'text', 'maxlength="30"').$input('mail', 'E-mail для входу', 'email').$input('pass', 'Пароль (щонайменше 8 символів)', 'password', 'autocomplete="new-password"').$input('pass2', 'Пароль ще раз', 'password', 'autocomplete="new-password"').'
	</div>
	<div class="block"><input class="button" type="submit" value="Встановити"/></div>
	</form>';
page_foot();
