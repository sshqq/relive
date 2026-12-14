<?php

/*
 * Оновлення бази після завантаження нових файлів ReLiveCMS.
 * Має власний вхід, бо до оновлення основний сайт може не працювати.
 */

require_once __DIR__.'/lib.php';

if (!is_file(HOME.'/incfiles/config.php')) {header('location: /install/'); exit;}
$config = require HOME.'/incfiles/config.php';
$db = db_open($config, $error);
if (!$db) {page_head('Оновлення ReLiveCMS'); echo err_html('Немає з\'єднання з базою даних.'); page_foot(); exit;}

// Не більше 10 спроб входу за 15 хвилин
$lock = HOME.'/incfiles/logs/update_attempts.json';
$attempts = array_filter((array)json_decode((string)@file_get_contents($lock), true), function ($t) { return $t > time() - 900; });

$error = '';
if (empty($_SESSION['update_admin']) && post_ok() && field('mail') !== '')
{
	$pass = (string)($_POST['pass'] ?? '');
	$row = $db->execute_query("SELECT `id`, `pass` FROM `users` WHERE `mail` = ? AND `level` = 1 AND `ban` = 0 LIMIT 1", array(h(field('mail'))))->fetch_assoc();
	// Старий формат LiveBook: md5(md5(екранований пароль))
	$legacy = md5(md5($db->real_escape_string(str_replace(array('\\', '|'), array('&#92;', 'I'), htmlentities(trim($pass), ENT_QUOTES, 'UTF-8')))));
	if (count($attempts) >= 10) $error = 'Забагато спроб. Спробуйте через 15 хвилин.';
	else if ($row && (password_verify($pass, $row['pass']) || (strlen($row['pass']) == 32 && hash_equals($row['pass'], $legacy))))
	{
		session_regenerate_id(true);
		$_SESSION['update_admin'] = (int)$row['id'];
	}
	else
	{
		$attempts[] = time();
		@file_put_contents($lock, json_encode(array_values($attempts)), LOCK_EX);
		$error = 'Невірні дані або це не адміністратор.';
	}
}

page_head('Оновлення ReLiveCMS');

if (empty($_SESSION['update_admin']))
{
	echo err_html($error).'<form class="block form_page" method="post" action="/install/update.php">
	<p>Увійдіть як адміністратор сайту.</p>
	<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'"/>
	<label>E-mail<input class="input" type="email" name="mail" required/></label>
	<label>Пароль<input class="input" type="password" name="pass" required/></label>
	<input class="button" type="submit" value="Увійти"/>
	</form>';
	page_foot(); exit;
}

$log = array();
$list = migrations();
$last = $list ? max(array_keys($list)) : 0;
if (post_ok() && !empty($_POST['run']))
{
	$error = migrate($db, true, $log);
	if (!$error) $db->query("UPDATE `settings` SET `updates` = `updates` + 1 WHERE `id` = 1");
	else error_log('Update: '.$error);
}
$now = db_version($db);

echo err_html(h($error));
if ($log) echo '<div class="ok">'.implode('<br/>', array_map('h', $log)).'</div>';
echo '<div class="block">Версія файлів: <b>'.RELIVE_VERSION.'</b><br/>Версія бази даних: <b>'.$now.'</b> з '.$last.'</div>';
if ($now >= $last) echo '<div class="block"><i class="ph ph-check-circle"></i> База даних актуальна. <br/><br/><a class="button2" href="/">На сайт</a></div>';
else
{
	echo '<div class="block">Буде виконано:<ul>';
	foreach ($list as $n => $file) if ($n > $now) echo '<li>'.h(basename($file)).'</li>';
	echo '</ul><p>Перед кожним кроком система створить резервну копію бази у incfiles/backup. Не закривайте сторінку до завершення.</p>
	<form method="post" action="/install/update.php"><input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'"/><input type="hidden" name="run" value="1"/>
	<input class="button" type="submit" value="Створити копію та оновити"/></form></div>';
}
page_foot();
