<?php

if (!empty($_POST['auth_mail']) && !empty($_POST['auth_pass']) && is_string($_POST['auth_mail']) && is_string($_POST['auth_pass']))
{
	$auth_mail = check($_POST['auth_mail']);
	$auth_pass = $_POST['auth_pass'];

	if (login_blocked($auth_mail)) $_SESSION['login_error'] = lang('Слишком много попыток входа. Попробуйте через 15 минут.', 'Забагато спроб входу. Спробуйте через 15 хвилин.');
	else
	{
		$arr_login = db_row("SELECT * FROM `users` WHERE `mail` = '".$auth_mail."' LIMIT 1");
		$arr_new = $arr_login ? null : db_row("SELECT * FROM `users_new` WHERE `mail` = '".$auth_mail."' LIMIT 1");

		if ($arr_login && password_check($auth_pass, $arr_login['pass']))
		{
			// Старий md5 замінюється сучасним хешем під час першого входу
			if (password_is_legacy($arr_login['pass']) || password_needs_rehash($arr_login['pass'], PASSWORD_DEFAULT))
				db_exec("UPDATE `users` SET `pass` = ? WHERE `id` = ?", array(password_make($auth_pass), $arr_login['id']));
			auth_login($arr_login['id']);
			go(URL.'/feed/');
		}
		else if ($arr_new && password_check($auth_pass, $arr_new['pass']))
		{
			// Пароль із листа підтверджує e-mail
			db_exec("INSERT INTO `users` SET `name` = ?, `surname` = ?, `mail` = ?, `pass` = ?, `sex` = 1, `regtime` = ?", array($arr_new['name'], $arr_new['surname'], $arr_new['mail'], password_make($auth_pass), time()));
			$new_id = $mysqli->insert_id;
			db_exec("DELETE FROM `users_new` WHERE `id` = ?", array($arr_new['id']));
			auth_login($new_id);
			go(URL.'/user/settings.php');
		}
		else
		{
			login_failed($auth_mail);
			$_SESSION['login_error'] = lang('Неверный e-mail или пароль.', 'Невірний e-mail або пароль.');
		}
	}
	go(URL.'/login.php');
}

$auth_token = auth_current();
if ($auth_token)
{
	$arr_auth = $mysqli->query("SELECT * FROM `users` WHERE `id` = '".(int)$auth_token['user_id']."' LIMIT 1")->fetch_array();
	if ($arr_auth)
	{
		$user = $arr_auth;
		$user_id = $user['id'];

		// Час активності оновлюється не частіше разу на хвилину
		if ($user['online'] == 0 || $user['visit'] < time() - 60)
		{
			$mysqli->query("UPDATE `users` SET `online` = 1, `visit` = '".time()."', `ip` = '".$ip."', `ua` = '".$ua."', `device` = '".$device."' WHERE `id` = '".$user_id."' LIMIT 1");
			$mysqli->query("UPDATE `friends` SET `online` = '".time()."' WHERE `friend_id` = '".$user_id."'");
			$mysqli->query("UPDATE `auth_tokens` SET `uptime` = '".time()."' WHERE `id` = '".$auth_token['id']."'");
		}
	}
}
else if (!empty($_COOKIE['rl_auth'])) cookie_set('rl_auth', '', 0);
